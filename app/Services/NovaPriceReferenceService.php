<?php

namespace App\Services;

use App\Models\NovaAuditLog;
use App\Models\NovaPriceReference;
use App\Models\NovaStaffRelationship;
use App\Models\RealEstateListing;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NovaPriceReferenceService
{
    /** Return verified comparables in the same province/district/type and within 30% of land area. */
    public function comparablesForListing(RealEstateListing $listing, ?string $referenceType = null, int $limit = 5): Collection
    {
        $area = (float) $listing->area;
        if ($area <= 0 || ! $listing->province_name || ! $listing->district_name || ! $listing->property_type) {
            return collect();
        }

        return NovaPriceReference::query()
            ->with(['createdBy', 'verifiedBy'])
            ->where('verification_status', 'verified')
            ->when($referenceType, fn ($query) => $query->where('reference_type', $referenceType))
            ->where('province_name', $listing->province_name)
            ->where('district_name', $listing->district_name)
            ->whereRaw('LOWER(property_type) = ?', [mb_strtolower($listing->property_type)])
            ->whereBetween('land_area', [$area * 0.7, $area * 1.3])
            ->orderByRaw('ABS(land_area - ?)', [$area])
            ->latest('observed_at')->latest('id')
            ->limit(max(1, min($limit, 50)))
            ->get();
    }

    /** Build a stable valuation evidence snapshot from the selected verified comparables. */
    public function comparableEvidence(RealEstateListing $listing, array $referenceIds, ?string $referenceType = null, int $limit = 5): array
    {
        $ids = collect($referenceIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $comparables = $this->comparablesForListing($listing, $referenceType, $limit)->keyBy('id');
        if ($ids->diff($comparables->keys())->isNotEmpty()) {
            throw ValidationException::withMessages([
                'selectedReferenceIds' => 'Chỉ chọn tham chiếu đã kiểm chứng phù hợp với khu vực, loại hình và khoảng diện tích của sản phẩm.',
            ]);
        }

        return ['price_references' => $ids->map(function ($id) use ($comparables) {
            $reference = $comparables->get($id);
            return [
                'id' => (int) $reference->id,
                'reference_type' => $reference->reference_type,
                'source' => $reference->source,
                'source_party' => $reference->source_party,
                'observed_at' => $reference->observed_at?->toDateString(),
                'total_price' => (string) $reference->total_price,
                'price_per_square_meter' => (string) $reference->price_per_square_meter,
                'land_area' => (string) $reference->land_area,
                'province_name' => $reference->province_name,
                'district_name' => $reference->district_name,
                'ward_name' => $reference->ward_name,
                'street_name' => $reference->street_name,
                'street_segment' => $reference->street_segment,
                'property_type' => $reference->property_type,
                'land_type' => $reference->land_type,
                'position' => $reference->position,
                'is_corner_lot' => (bool) $reference->is_corner_lot,
                'verified_by_user_id' => (int) $reference->verified_by_user_id,
                'verified_at' => $reference->verified_at?->toIso8601String(),
            ];
        })->all()];
    }

    public function record(User $actor, array $data): NovaPriceReference
    {
        $this->assertRole($actor, ['expert', 'team_lead_expert', 'admin']);
        $total = (string) ($data['total_price'] ?? '');
        if (! is_numeric($total) || (float) $total <= 0 || (float) $total > 9999999999999999.99) {
            throw ValidationException::withMessages(['total_price' => 'Tổng giá tham chiếu không hợp lệ.']);
        }
        if (! in_array($data['reference_type'] ?? '', ['verified_transaction', 'government_rate', 'market_asking'], true)) {
            throw ValidationException::withMessages(['reference_type' => 'Loại tham chiếu không hợp lệ.']);
        }

        return DB::transaction(function () use ($actor, $data, $total) {
            $area = (float) $data['land_area'];
            $reference = NovaPriceReference::query()->create([
                'province_name' => trim($data['province_name']),
                'district_name' => trim($data['district_name']),
                'ward_name' => trim($data['ward_name']),
                'street_name' => trim($data['street_name'] ?? '') ?: null,
                'street_segment' => trim($data['street_segment'] ?? '') ?: null,
                'property_type' => $data['property_type'],
                'land_type' => trim($data['land_type'] ?? '') ?: null,
                'position' => $data['position'] ?: null,
                'is_corner_lot' => (bool) ($data['is_corner_lot'] ?? false),
                'land_area' => $area,
                'front_width' => $data['front_width'] ?: null,
                'construction_area' => $data['construction_area'] ?: null,
                'house_condition' => trim($data['house_condition'] ?? '') ?: null,
                'reference_type' => $data['reference_type'],
                'total_price' => $total,
                'price_per_square_meter' => round((float) $total / $area, 2),
                'currency' => 'VND',
                'observed_at' => $data['observed_at'],
                'source' => trim($data['source']),
                'source_party' => trim($data['source_party'] ?? '') ?: null,
                'verification_status' => 'unverified',
                'created_by_user_id' => $actor->id,
                'notes' => trim($data['notes'] ?? '') ?: null,
                'evidence' => array_filter(['url' => trim($data['evidence_url'] ?? '')]),
            ]);
            $this->audit($actor, 'price_reference.recorded', $reference, null, [
                'reference_type' => $reference->reference_type,
                'total_price' => $reference->total_price,
                'verification_status' => $reference->verification_status,
            ], $reference->source);

            return $reference;
        });
    }

    public function verify(User $actor, int $referenceId, string $reason): NovaPriceReference
    {
        $this->assertRole($actor, ['team_lead_expert', 'admin']);
        if (mb_strlen(trim($reason)) < 5) {
            throw ValidationException::withMessages(['reason' => 'Ghi căn cứ kiểm chứng dữ liệu tham chiếu.']);
        }

        return DB::transaction(function () use ($actor, $referenceId, $reason) {
            $reference = NovaPriceReference::query()->lockForUpdate()->findOrFail($referenceId);
            if ($reference->verification_status !== 'unverified') {
                throw ValidationException::withMessages(['reference' => 'Dữ liệu này đã được xử lý.']);
            }
            if ((int) $reference->created_by_user_id === (int) $actor->id) {
                throw new AuthorizationException('Người nhập không được tự kiểm chứng dữ liệu tham chiếu của mình.');
            }
            if (! $actor->hasNovaRole(['admin'])) {
                $managesCreator = NovaStaffRelationship::query()
                    ->where('manager_user_id', $actor->id)
                    ->where('staff_user_id', $reference->created_by_user_id)
                    ->where('branch', 'expert')
                    ->where('status', 'active')
                    ->whereNull('effective_until')
                    ->exists();
                if (! $managesCreator) {
                    throw new AuthorizationException('Chỉ được kiểm chứng dữ liệu do chuyên gia trong nhóm bạn quản lý nhập.');
                }
            }

            $old = ['verification_status' => $reference->verification_status];
            $reference->forceFill([
                'verification_status' => 'verified',
                'verified_by_user_id' => $actor->id,
                'verified_at' => now(),
                'notes' => trim(($reference->notes ? $reference->notes . "\n" : '') . 'Kiểm chứng: ' . trim($reason)),
            ])->save();
            $this->audit($actor, 'price_reference.verified', $reference, $old, [
                'verification_status' => $reference->verification_status,
                'verified_by_user_id' => $actor->id,
                'verified_at' => $reference->verified_at?->toIso8601String(),
            ], trim($reason));

            return $reference;
        });
    }

    private function assertRole(User $actor, array $roles): void
    {
        if (! $actor->hasNovaRole($roles) || ! $actor->hasVerifiedNovaSession()) {
            throw new AuthorizationException('Tài khoản không có quyền quản lý dữ liệu giá tham chiếu NOVA.');
        }
    }

    private function audit(User $actor, string $event, NovaPriceReference $reference, ?array $old, array $new, ?string $reason): void
    {
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id,
            'event' => $event,
            'subject_type' => NovaPriceReference::class,
            'subject_id' => $reference->id,
            'reason' => $reason,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
