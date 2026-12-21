<?php

namespace App\Services;

use App\Models\NovaAuditLog;
use App\Models\NovaListingWorkflow;
use App\Models\NovaStaffRelationship;
use App\Models\NovaValuation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NovaListingWorkflowService
{
    /** Create the canonical legacy listing and its private NOVA intake record. */
    public function createIntake(User $actor, array $data, array $mediaPaths = []): NovaListingWorkflow
    {
        $this->assertRole($actor, ['ctv', 'team_lead_ctv', 'expert', 'team_lead_expert', 'admin']);

        return DB::transaction(function () use ($actor, $data, $mediaPaths) {
            $sourceUserId = (int) ($data['source_user_id'] ?: $actor->id);
            $ownerUserId = (int) ($data['owner_user_id'] ?: $actor->id);
            $this->assertInActorScope($actor, $sourceUserId);
            $this->assertInActorScope($actor, $ownerUserId);

            $code = $this->uniqueCode();
            $listing = \App\Models\RealEstateListing::query()->create([
                'code' => $code,
                'title' => trim($data['title']),
                'type' => $data['transaction_type'],
                'property_type' => $data['property_type'],
                'province_name' => trim($data['province_name']),
                'district_name' => trim($data['district_name']),
                'ward_name' => trim($data['ward_name']),
                // Exact address and owner contact stay in the protected Nova workflow row.
                'address' => null,
                'area' => $data['land_area'],
                'front_width' => $data['front_width'] ?: null,
                'road_width' => $data['road_width'] ?: null,
                'floors' => $data['floors'] ?: null,
                'bedrooms' => $data['bedrooms'] ?: null,
                'toilets' => $data['toilets'] ?: null,
                'price' => $data['asking_price'],
                'price_unit' => $data['price_unit'],
                'description' => trim($data['description'] ?? ''),
                'youtube_link' => $data['video_link'] ?: null,
                'images' => null,
                'user_id' => $actor->id,
                'is_sold' => false,
                // The legacy public API only returns active records; NOVA review never publishes a listing.
                'status' => 'pending',
                'published_at' => null,
            ]);

            $workflow = NovaListingWorkflow::query()->create([
                'listing_id' => $listing->id,
                'source_user_id' => $sourceUserId,
                'entered_by_user_id' => $actor->id,
                'owner_user_id' => $ownerUserId,
                'status' => 'new_submitted',
                'submitted_at' => now(),
                'precise_address' => trim($data['precise_address']),
                'land_type' => $data['land_type'] ?: null,
                'construction_area' => $data['construction_area'] ?: null,
                'usable_area' => $data['usable_area'] ?: null,
                'legal_status' => $data['legal_status'],
                'legal_notes' => trim($data['legal_notes'] ?? '') ?: null,
                'owner_name' => trim($data['owner_name']),
                'owner_phone' => trim($data['owner_phone']),
                'media_paths' => array_values($mediaPaths),
            ]);

            $this->syncApartment($listing->id, $data);

            \App\Models\NovaValuation::query()->create([
                'listing_id' => $listing->id,
                'valuation_type' => 'asking',
                'amount' => $this->priceInVnd((float) $data['asking_price'], $data['price_unit']),
                'currency' => 'VND',
                'status' => 'recorded',
                'created_by_user_id' => $actor->id,
                'effective_date' => today(),
                'source' => 'Giá chào do nhân sự khai báo',
                'rationale' => 'Giữ riêng giá chào ban đầu; không dùng làm giá cuối được duyệt.',
            ]);

            $this->audit($actor, 'listing.intake_started', $workflow, null, [
                'listing_id' => $listing->id,
                'listing_code' => $listing->code,
                'status' => $workflow->status,
                'source_user_id' => $sourceUserId,
                'owner_user_id' => $ownerUserId,
                'media_count' => count($mediaPaths),
                'property_type' => $data['property_type'],
                'accuracy_confirmed' => ! empty($data['accuracy_confirmed']),
            ], null);

            return $workflow;
        });
    }

    /** Update an information-requested intake without creating a second legacy listing. */
    public function updateIntake(User $actor, int $workflowId, array $data, array $mediaPaths = []): NovaListingWorkflow
    {
        $this->assertRole($actor, ['ctv', 'team_lead_ctv', 'expert', 'team_lead_expert', 'admin']);

        return DB::transaction(function () use ($actor, $workflowId, $data, $mediaPaths) {
            $workflow = NovaListingWorkflow::query()->lockForUpdate()->findOrFail($workflowId);
            $this->assertWorkflowScope($actor, $workflow);
            if ($workflow->status !== 'needs_information' || ! $this->canEditIntake($actor, $workflow)) {
                throw new AuthorizationException('Chỉ người phụ trách hoặc quản lý được cập nhật hồ sơ đang cần bổ sung.');
            }

            // Who found the source and when it first arrived are fixed facts: a resubmission never rewrites them.
            $ownerUserId = (int) ($data['owner_user_id'] ?: $actor->id);
            $this->assertInActorScope($actor, $ownerUserId);
            $listing = $workflow->listing()->lockForUpdate()->firstOrFail();

            $listing->forceFill([
                'title' => trim($data['title']),
                'type' => $data['transaction_type'],
                'property_type' => $data['property_type'],
                'province_name' => trim($data['province_name']),
                'district_name' => trim($data['district_name']),
                'ward_name' => trim($data['ward_name']),
                'area' => $data['land_area'],
                'front_width' => $data['front_width'] ?: null,
                'road_width' => $data['road_width'] ?: null,
                'floors' => $data['floors'] ?: null,
                'bedrooms' => $data['bedrooms'] ?: null,
                'toilets' => $data['toilets'] ?: null,
                'price' => $data['asking_price'],
                'price_unit' => $data['price_unit'],
                'description' => trim($data['description'] ?? ''),
                'youtube_link' => $data['video_link'] ?: null,
            ])->save();

            $workflow->forceFill([
                'owner_user_id' => $ownerUserId,
                'status' => 'new_submitted',
                'precise_address' => trim($data['precise_address']),
                'land_type' => $data['land_type'] ?: null,
                'construction_area' => $data['construction_area'] ?: null,
                'usable_area' => $data['usable_area'] ?: null,
                'legal_status' => $data['legal_status'],
                'legal_notes' => trim($data['legal_notes'] ?? '') ?: null,
                // A manager without access to the owner's contact leaves these blank; the stored values are then kept.
                'owner_name' => trim((string) ($data['owner_name'] ?? '')) ?: $workflow->owner_name,
                'owner_phone' => trim((string) ($data['owner_phone'] ?? '')) ?: $workflow->owner_phone,
                'media_paths' => array_values(array_merge($workflow->media_paths ?? [], $mediaPaths)),
            ])->save();

            $this->syncApartment($listing->id, $data);

            // Asking-price history is append-only: a changed price closes the old row and adds a new one.
            $askingAmount = $this->priceInVnd((float) $data['asking_price'], $data['price_unit']);
            $currentAsking = NovaValuation::query()->where('listing_id', $listing->id)->where('valuation_type', 'asking')->where('status', 'recorded')->latest('id')->first();
            if (! $currentAsking || abs((float) $currentAsking->amount - $askingAmount) > 0.5) {
                if ($currentAsking) NovaValuation::query()->where('listing_id', $listing->id)->where('valuation_type', 'asking')->where('status', 'recorded')->update(['status' => 'superseded']);
                NovaValuation::query()->create([
                    'listing_id' => $listing->id, 'valuation_type' => 'asking', 'status' => 'recorded', 'amount' => $askingAmount, 'currency' => 'VND',
                    'created_by_user_id' => $actor->id, 'effective_date' => today(),
                    'source' => 'Giá chào do nhân sự khai báo',
                    'rationale' => 'Cập nhật theo lần bổ sung hồ sơ; không dùng làm giá cuối được duyệt.',
                ]);
            }

            $this->audit($actor, 'listing.information_resubmitted', $workflow, ['status' => 'needs_information'], [
                'status' => $workflow->status,
                'listing_code' => $listing->code,
                'media_count_added' => count($mediaPaths),
            ], trim($data['supplement_note'] ?? '') ?: 'Cập nhật hồ sơ theo yêu cầu bổ sung.');

            return $workflow->load('listing');
        });
    }

    /** Apartment attributes exist only for property_type "Căn hộ"; switching the type removes them. */
    private function syncApartment(int $listingId, array $data): void
    {
        if (($data['property_type'] ?? '') !== 'Căn hộ') {
            \App\Models\NovaApartmentDetail::query()->where('listing_id', $listingId)->delete();
            return;
        }
        $values = [];
        foreach (\App\Models\NovaApartmentDetail::FORM_FIELDS as $key => $column) {
            $value = $data[$key] ?? null;
            $values[$column] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : ($value === '' ? null : $value);
        }
        \App\Models\NovaApartmentDetail::query()->updateOrCreate(['listing_id' => $listingId], $values);
    }

    /** A single existing listing ID remains the canonical record throughout its NOVA lifecycle. */
    public function startIntake(User $actor, int $listingId, ?int $sourceUserId = null): NovaListingWorkflow
    {
        $this->assertRole($actor, ['ctv', 'team_lead_ctv', 'expert', 'team_lead_expert', 'admin']);

        return DB::transaction(function () use ($actor, $listingId, $sourceUserId) {
            $listing = \App\Models\RealEstateListing::query()->findOrFail($listingId);
            $this->assertInActorScope($actor, (int) $listing->user_id);
            $sourceUserId = $sourceUserId ?? $actor->id;
            $this->assertInActorScope($actor, (int) $sourceUserId);
            $workflow = NovaListingWorkflow::query()->firstOrCreate(
                ['listing_id' => $listingId],
                [
                    'source_user_id' => $sourceUserId,
                    'entered_by_user_id' => $actor->id,
                    'status' => 'new_submitted',
                    'submitted_at' => now(),
                ]
            );

            if (! $workflow->wasRecentlyCreated) {
                throw ValidationException::withMessages(['listing' => 'Sản phẩm đã có hồ sơ NOVA; hãy cập nhật hồ sơ hiện có.']);
            }

            $this->audit($actor, 'listing.intake_started', $workflow, null, [
                'listing_id' => $listingId,
                'status' => $workflow->status,
                'source_user_id' => $workflow->source_user_id,
            ], null);

            return $workflow;
        });
    }

    public function startDuplicateCheck(User $actor, int $workflowId): NovaListingWorkflow
    {
        $this->assertRole($actor, ['ctv', 'team_lead_ctv', 'expert', 'team_lead_expert', 'admin']);

        return $this->transition($actor, $workflowId, 'new_submitted', 'duplicate_check', 'listing.duplicate_check_started');
    }

    /** Move an intake record to expert verification after duplicate screening. */
    public function requestVerification(User $actor, int $workflowId): NovaListingWorkflow
    {
        $this->assertRole($actor, ['ctv', 'team_lead_ctv', 'expert', 'team_lead_expert', 'admin']);

        return $this->transition($actor, $workflowId, 'duplicate_check', 'pending_verification', 'listing.verification_requested');
    }

    public function requestInformation(User $actor, int $workflowId, string $reason): NovaListingWorkflow
    {
        $this->assertRole($actor, ['team_lead_ctv', 'team_lead_expert', 'expert', 'admin']);

        return DB::transaction(function () use ($actor, $workflowId, $reason) {
            $workflow = NovaListingWorkflow::query()->lockForUpdate()->findOrFail($workflowId);
            $this->assertWorkflowScope($actor, $workflow);
            if (! in_array($workflow->status, ['new_submitted', 'duplicate_check', 'pending_verification'], true)) {
                throw ValidationException::withMessages(['status' => 'Hồ sơ hiện không thể yêu cầu bổ sung.']);
            }

            $old = ['status' => $workflow->status];
            $workflow->forceFill(['status' => 'needs_information'])->save();
            $this->audit($actor, 'listing.information_requested', $workflow, $old, ['status' => $workflow->status], $reason);

            return $workflow;
        });
    }

    public function markDuplicate(User $actor, int $workflowId, int $duplicateListingId, string $reason): NovaListingWorkflow
    {
        $this->assertRole($actor, ['team_lead_ctv', 'team_lead_expert', 'expert', 'admin']);

        return DB::transaction(function () use ($actor, $workflowId, $duplicateListingId, $reason) {
            $workflow = NovaListingWorkflow::query()->lockForUpdate()->findOrFail($workflowId);
            $this->assertWorkflowScope($actor, $workflow);
            if ($workflow->status !== 'duplicate_check' || $workflow->listing_id === $duplicateListingId) {
                throw ValidationException::withMessages(['status' => 'Chỉ có thể đánh dấu trùng trong bước kiểm tra và phải chọn sản phẩm khác.']);
            }

            $candidate = \App\Models\RealEstateListing::query()->findOrFail($duplicateListingId);
            $listing = $workflow->listing()->firstOrFail();
            $sameArea = $listing->area && $candidate->area
                && abs((float) $listing->area - (float) $candidate->area) <= max(5, (float) $listing->area * 0.2);
            $sameLocality = ($listing->ward_name && $candidate->ward_name === $listing->ward_name)
                || ($listing->district_name && $candidate->district_name === $listing->district_name);
            if (! $sameArea || ! $sameLocality) {
                throw ValidationException::withMessages(['duplicateOf' => 'Chỉ có thể liên kết sản phẩm cùng khu vực và có diện tích gần nhau.']);
            }
            $old = ['status' => $workflow->status, 'duplicate_of_listing_id' => $workflow->duplicate_of_listing_id];
            $workflow->forceFill(['status' => 'duplicate', 'duplicate_of_listing_id' => $duplicateListingId])->save();
            $this->audit($actor, 'listing.marked_duplicate', $workflow, $old, [
                'status' => $workflow->status,
                'duplicate_of_listing_id' => $duplicateListingId,
            ], $reason);

            return $workflow;
        });
    }

    public function reject(User $actor, int $workflowId, string $reason): NovaListingWorkflow
    {
        $this->assertRole($actor, ['team_lead_expert', 'expert', 'admin']);

        return DB::transaction(function () use ($actor, $workflowId, $reason) {
            $workflow = NovaListingWorkflow::query()->lockForUpdate()->findOrFail($workflowId);
            $this->assertWorkflowScope($actor, $workflow);
            if (! in_array($workflow->status, ['new_submitted', 'duplicate_check', 'pending_verification', 'pending_approval', 'needs_information'], true)) {
                throw ValidationException::withMessages(['status' => 'Hồ sơ hiện không thể từ chối.']);
            }

            $old = ['status' => $workflow->status];
            $workflow->forceFill(['status' => 'rejected', 'rejection_reason' => $reason])->save();
            $this->audit($actor, 'listing.rejected', $workflow, $old, ['status' => $workflow->status], $reason);

            return $workflow;
        });
    }

    /** Mark a property verified and place it in the pricing / approval queue. */
    public function verify(User $actor, int $workflowId, string $reason): NovaListingWorkflow
    {
        $this->assertRole($actor, ['expert', 'team_lead_expert', 'admin']);

        return DB::transaction(function () use ($actor, $workflowId, $reason) {
            $workflow = NovaListingWorkflow::query()->lockForUpdate()->findOrFail($workflowId);
            $this->assertWorkflowScope($actor, $workflow);
            if ($workflow->status !== 'pending_verification') {
                throw ValidationException::withMessages(['status' => 'Hồ sơ không ở trạng thái chờ xác minh.']);
            }

            $old = ['status' => $workflow->status];
            $workflow->forceFill([
                'status' => 'pending_approval',
                'verified_by_user_id' => $actor->id,
                'verified_at' => now(),
            ])->save();
            $this->audit($actor, 'listing.verified', $workflow, $old, ['status' => $workflow->status], $reason);

            return $workflow;
        });
    }

    /** Only NOVA admins can admit a listing until the product-approval role is confirmed. */
    public function approve(User $actor, int $workflowId, string $reason): NovaListingWorkflow
    {
        $this->assertRole($actor, ['admin']);

        return DB::transaction(function () use ($actor, $workflowId, $reason) {
            $workflow = NovaListingWorkflow::query()->lockForUpdate()->findOrFail($workflowId);
            $this->assertWorkflowScope($actor, $workflow);
            if ($workflow->status !== 'pending_approval' || ! $workflow->verified_at) {
                throw ValidationException::withMessages(['status' => 'Chỉ hồ sơ đã xác minh mới được đưa vào kho.']);
            }

            $hasApprovedPrice = NovaValuation::query()
                ->where('listing_id', $workflow->listing_id)
                ->where('valuation_type', 'approved_final')
                ->where('status', 'approved')
                ->exists();

            if (! $hasApprovedPrice) {
                throw ValidationException::withMessages(['valuation' => 'Cần có giá cuối được duyệt trước khi đưa sản phẩm vào kho.']);
            }

            $old = ['status' => $workflow->status];
            $workflow->forceFill([
                'status' => 'approved',
                'approved_by_user_id' => $actor->id,
                'approved_at' => now(),
            ])->save();
            $this->audit($actor, 'listing.approved', $workflow, $old, ['status' => $workflow->status], $reason);

            app(NovaCrmService::class)->generateReverseMatches($actor, $workflow->listing);

            return $workflow;
        });
    }

    private function transition(User $actor, int $workflowId, string $from, string $to, string $event): NovaListingWorkflow
    {
        return DB::transaction(function () use ($actor, $workflowId, $from, $to, $event) {
            $workflow = NovaListingWorkflow::query()->lockForUpdate()->findOrFail($workflowId);
            $this->assertWorkflowScope($actor, $workflow);
            if ($workflow->status !== $from) {
                throw ValidationException::withMessages(['status' => 'Trạng thái hồ sơ đã thay đổi; vui lòng tải lại.']);
            }

            $workflow->forceFill(['status' => $to])->save();
            $this->audit($actor, $event, $workflow, ['status' => $from], ['status' => $to], null);

            return $workflow;
        });
    }

    private function assertRole(User $actor, array $roles): void
    {
        if (! $actor->hasNovaRole($roles) || ! $actor->hasVerifiedNovaSession()) {
            throw new AuthorizationException('Tài khoản không có quyền thực hiện thao tác nguồn hàng NOVA.');
        }
    }

    private function assertInActorScope(User $actor, int $userId): void
    {
        if ((int) $actor->id === $userId || $actor->hasNovaRole(['admin'])) {
            return;
        }

        $profile = NovaStaffProfile::query()->where('user_id', $actor->id)->firstOrFail();
        if (! in_array($profile->nova_role, ['team_lead_ctv', 'team_lead_expert'], true)) {
            throw new AuthorizationException('Chỉ Admin hoặc trưởng nhóm được chọn nhân sự khác làm nguồn/phụ trách sản phẩm.');
        }

        $allowed = NovaStaffRelationship::query()
            ->where('manager_user_id', $actor->id)
            ->where('staff_user_id', $userId)
            ->where('branch', $profile->nova_role === 'team_lead_ctv' ? 'ctv' : 'expert')
            ->where('status', 'active')
            ->whereNull('effective_until')
            ->exists();

        if (! $allowed) {
            throw new AuthorizationException('Nhân sự được chọn không thuộc phạm vi quản lý hiện tại.');
        }
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'NOVA-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
        } while (\App\Models\RealEstateListing::query()->where('code', $code)->exists());

        return $code;
    }

    private function priceInVnd(float $amount, string $unit): float
    {
        return match ($unit) {
            'Tỷ' => $amount * 1_000_000_000,
            'Triệu' => $amount * 1_000_000,
            default => $amount,
        };
    }

    private function canEditIntake(User $actor, NovaListingWorkflow $workflow): bool
    {
        if ((int) $workflow->entered_by_user_id === (int) $actor->id || $actor->hasNovaRole(['admin'])) {
            return true;
        }

        return NovaStaffRelationship::query()
            ->where('manager_user_id', $actor->id)
            ->where('staff_user_id', $workflow->entered_by_user_id)
            ->where('branch', $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert')
            ->where('status', 'active')
            ->whereNull('effective_until')
            ->exists();
    }

    private function assertWorkflowScope(User $actor, NovaListingWorkflow $workflow): void
    {
        if ($actor->hasNovaRole(['admin'])) {
            return;
        }

        $allowedUserIds = [(int) $actor->id];
        if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
            $allowedUserIds = array_merge($allowedUserIds, NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)
                ->where('branch', $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert')
                ->where('status', 'active')
                ->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }

        $workflowUsers = array_filter([
            (int) $workflow->source_user_id,
            (int) $workflow->entered_by_user_id,
            (int) $workflow->owner_user_id,
        ]);

        if (! array_intersect($allowedUserIds, $workflowUsers)) {
            throw new AuthorizationException('Hồ sơ nguồn hàng nằm ngoài phạm vi được giao.');
        }
    }

    private function audit(User $actor, string $event, NovaListingWorkflow $workflow, ?array $old, array $new, ?string $reason): void
    {
        $request = request();
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'event' => $event,
            'subject_type' => NovaListingWorkflow::class,
            'subject_id' => $workflow->id,
            'reason' => $reason,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request ? $request->ip() : null,
            'user_agent' => $request ? $request->userAgent() : null,
            'created_at' => now(),
        ]);
    }
}
