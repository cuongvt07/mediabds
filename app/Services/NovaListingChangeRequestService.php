<?php

namespace App\Services;

use App\Models\NovaAuditLog;
use App\Models\NovaCustomerListingMatch;
use App\Models\NovaListingChangeRequest;
use App\Models\NovaListingWorkflow;
use App\Models\NovaValuation;
use App\Models\RealEstateListing;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NovaListingChangeRequestService
{
    private const ROLES = ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'];

    public function submit(User $actor, int $listingId, array $input, string $reason, array $uploads = []): NovaListingChangeRequest
    {
        $this->assertActor($actor);
        return DB::transaction(function () use ($actor, $listingId, $input, $reason, $uploads) {
            $listing = RealEstateListing::query()->novaInventory()->whereKey($listingId)->lockForUpdate()->firstOrFail();
            $workflow = NovaListingWorkflow::query()->where('listing_id', $listing->id)->lockForUpdate()->firstOrFail();
            $this->assertWorkflowScope($actor, $workflow);
            if (NovaListingChangeRequest::query()->where('listing_id', $listing->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['changeRequest' => 'Sản phẩm đang có yêu cầu chỉnh sửa chờ duyệt.']);
            }

            $values = [
                'title' => trim($input['title']), 'description' => trim($input['description'] ?? ''),
                'legal_status' => trim($input['legal_status']), 'area' => (float) $input['area'],
                'asking_price' => (float) $input['asking_price'], 'price_unit' => $input['price_unit'],
                'video_link' => trim($input['video_link'] ?? ''),
            ];
            $old = [
                'title' => $listing->title, 'description' => $listing->description ?? '',
                'legal_status' => $workflow->legal_status ?? '', 'area' => (float) $listing->area,
                'asking_price' => (float) $listing->price, 'price_unit' => $listing->price_unit,
                'video_link' => $listing->youtube_link ?? '',
            ];
            $changes = [];
            foreach ($values as $key => $value) {
                if ((string) $old[$key] !== (string) $value) $changes[$key] = ['old' => $old[$key], 'new' => $value];
            }
            if ($uploads !== []) $changes['media'] = ['old' => count($workflow->media_paths ?? []), 'new' => count($uploads), 'paths' => $uploads];
            if ($changes === []) throw ValidationException::withMessages(['changeRequest' => 'Chưa có thông tin nào thay đổi.']);

            $request = NovaListingChangeRequest::query()->create([
                'listing_id' => $listing->id, 'requested_by' => $actor->id, 'status' => 'pending',
                'changes' => $changes, 'reason' => trim($reason),
            ]);
            $this->audit($actor, 'listing.change_requested', $request, null, ['listing_id' => $listing->id, 'changes' => $this->auditChanges($changes)], $reason);
            return $request;
        });
    }

    public function approve(User $actor, int $requestId, string $reviewNote = ''): NovaListingChangeRequest
    {
        $this->assertAdmin($actor);
        return DB::transaction(function () use ($actor, $requestId, $reviewNote) {
            $request = NovaListingChangeRequest::query()->lockForUpdate()->findOrFail($requestId);
            if ($request->status !== 'pending') throw ValidationException::withMessages(['changeRequest' => 'Yêu cầu này đã được xử lý.']);
            if ((int) $request->requested_by === (int) $actor->id) throw new AuthorizationException('Người gửi không được tự duyệt yêu cầu chỉnh sửa.');
            $listing = RealEstateListing::query()->whereKey($request->listing_id)->lockForUpdate()->firstOrFail();
            $workflow = NovaListingWorkflow::query()->where('listing_id', $listing->id)->lockForUpdate()->firstOrFail();
            $changes = $request->changes ?? [];
            $old = [];
            foreach ($changes as $key => $pair) $old[$key] = $pair['old'] ?? null;

            $listingValues = [];
            foreach (['title', 'description', 'area', 'video_link'] as $field) {
                if (isset($changes[$field])) $listingValues[match ($field) {
                    'video_link' => 'youtube_link', default => $field,
                }] = $changes[$field]['new'];
            }
            if (isset($changes['asking_price'])) {
                $listingValues['price'] = $changes['asking_price']['new'];
                $listingValues['price_unit'] = $changes['price_unit']['new'] ?? $listing->price_unit;
            }
            if (isset($changes['price_unit'])) $listingValues['price_unit'] = $changes['price_unit']['new'];
            if (isset($changes['asking_price']) || isset($changes['price_unit'])) {
                NovaValuation::query()->create([
                    'listing_id' => $listing->id, 'valuation_type' => 'asking', 'amount' => $this->priceInVnd((float) $listingValues['price'], $listingValues['price_unit']),
                    'currency' => 'VND', 'status' => 'recorded', 'created_by_user_id' => $request->requested_by,
                    'effective_date' => today(), 'source' => 'Yêu cầu chỉnh sửa sản phẩm đã duyệt',
                    'rationale' => 'Giá chào mới được lưu riêng; không ghi đè giá cuối đã duyệt.',
                ]);
            }
            $listing->fill($listingValues)->save();
            if (isset($changes['legal_status'])) $workflow->legal_status = $changes['legal_status']['new'];
            if (isset($changes['media']['paths'])) $workflow->media_paths = array_values(array_merge($workflow->media_paths ?? [], $changes['media']['paths']));

            $priceImpact = isset($changes['asking_price']) || isset($changes['price_unit']) || isset($changes['area']);
            if ($priceImpact) {
                NovaValuation::query()->where('listing_id', $listing->id)->where('valuation_type', 'approved_final')->where('status', 'approved')->update(['status' => 'superseded']);
                $workflow->status = 'pending_approval';
                $workflow->approved_by_user_id = null;
                $workflow->approved_at = null;
            }
            $workflow->save();
            // Refresh only undecided suggestions. Confirmed/dismissed decisions are a staff review history.
            NovaCustomerListingMatch::query()->where('listing_id', $listing->id)->where('status', 'suggested')->update(['status' => 'stale']);
            $request->forceFill(['status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => trim($reviewNote) ?: null])->save();
            $new = [];
            foreach ($changes as $key => $pair) $new[$key] = $pair['new'] ?? null;
            $new['workflow_status'] = $workflow->status;
            $new['approved_final_superseded'] = $priceImpact;
            $this->audit($actor, 'listing.change_approved', $request, $old, $new, $reviewNote ?: $request->reason);

            if (! $priceImpact && RealEstateListing::query()->novaInventory()->whereKey($listing->id)->exists()) {
                app(NovaCrmService::class)->generateReverseMatches($actor, $listing->fresh());
            }
            return $request;
        });
    }

    public function reject(User $actor, int $requestId, string $reviewNote): NovaListingChangeRequest
    {
        $this->assertAdmin($actor);
        return DB::transaction(function () use ($actor, $requestId, $reviewNote) {
            $request = NovaListingChangeRequest::query()->lockForUpdate()->findOrFail($requestId);
            if ($request->status !== 'pending') throw ValidationException::withMessages(['changeRequest' => 'Yêu cầu này đã được xử lý.']);
            if ((int) $request->requested_by === (int) $actor->id) throw new AuthorizationException('Người gửi không được tự xử lý yêu cầu chỉnh sửa của mình.');
            $request->forceFill(['status' => 'rejected', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => trim($reviewNote)])->save();
            $this->audit($actor, 'listing.change_rejected', $request, ['status' => 'pending'], ['status' => 'rejected'], $reviewNote);
            return $request;
        });
    }

    private function audit(User $actor, string $event, NovaListingChangeRequest $request, ?array $old, array $new, ?string $reason): void
    {
        NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => $event, 'subject_type' => NovaListingChangeRequest::class, 'subject_id' => $request->id, 'reason' => trim((string) $reason) ?: null, 'old_values' => $old, 'new_values' => $new, 'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent()]);
    }

    private function auditChanges(array $changes): array { foreach ($changes as &$change) unset($change['paths']); return $changes; }
    private function priceInVnd(float $amount, string $unit): float { return match ($unit) { 'Tỷ' => $amount * 1_000_000_000, 'Triệu' => $amount * 1_000_000, default => $amount }; }
    private function assertActor(User $actor): void { if (! $actor->hasNovaRole(self::ROLES) || ! $actor->hasVerifiedNovaSession()) throw new AuthorizationException('Không có quyền gửi yêu cầu chỉnh sửa sản phẩm.'); }
    private function assertAdmin(User $actor): void { if (! $actor->hasNovaRole(['admin']) || ! $actor->hasVerifiedNovaSession()) throw new AuthorizationException('Chỉ Admin được duyệt yêu cầu chỉnh sửa sản phẩm.'); }

    private function assertWorkflowScope(User $actor, NovaListingWorkflow $workflow): void
    {
        if ($actor->hasNovaRole(['admin'])) return;
        $allowedUserIds = [(int) $actor->id];
        if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
            $allowedUserIds = array_merge($allowedUserIds, \App\Models\NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)
                ->where('branch', $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert')
                ->where('status', 'active')->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }
        $workflowUsers = array_filter([(int) $workflow->source_user_id, (int) $workflow->entered_by_user_id, (int) $workflow->owner_user_id]);
        if (! array_intersect($allowedUserIds, $workflowUsers)) throw new AuthorizationException('Sản phẩm nằm ngoài phạm vi nguồn hàng được quản lý.');
    }
}
