<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\NovaAuditLog;
use App\Models\NovaCustomerListingMatch;
use App\Models\NovaCustomerNeed;
use App\Models\NovaCustomerAppointment;
use App\Models\NovaStaffRelationship;
use App\Models\RealEstateListing;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NovaCrmService
{
    public function saveNeed(User $actor, array $data): NovaCustomerNeed
    {
        $this->assertRole($actor, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']);
        return DB::transaction(function () use ($actor, $data) {
            $phone = preg_replace('/\D+/', '', $data['phone']);
            $phoneVariants = [$phone, trim($data['phone'])];
            if (str_starts_with($phone, '84')) $phoneVariants[] = '0' . substr($phone, 2);
            if (str_starts_with($phone, '0')) $phoneVariants[] = '+84' . substr($phone, 1);
            $customer = Customer::query()->where(function ($query) use ($phoneVariants) { $query->whereIn('phone', array_values(array_unique($phoneVariants)))->orWhereIn('phone2', array_values(array_unique($phoneVariants))); })->first();
            if ($customer && ! $this->customerVisible($actor, $customer)) {
                throw ValidationException::withMessages(['phone' => 'Số điện thoại đã có hồ sơ thuộc nhân sự khác. Hãy liên hệ quản lý để tránh tạo trùng.']);
            }
            if (! $customer) {
                $customer = Customer::query()->create([
                    'code' => Customer::generateCode(), 'name' => trim($data['name']), 'phone' => trim($data['phone']),
                    'status' => 'khach_mua_o', 'assigned_user_id' => $actor->id,
                    'budget_from' => $data['budget_from'] ?: null, 'budget_to' => $data['budget_to'] ?: null,
                    'description' => trim($data['criteria_notes'] ?? '') ?: null,
                ]);
            } else {
                $customer->fill(['name' => trim($data['name']), 'budget_from' => $data['budget_from'] ?: null, 'budget_to' => $data['budget_to'] ?: null])->save();
            }
            $customer->forceFill(['assigned_user_id' => $customer->assigned_user_id ?: $actor->id])->save();
            $previousNeedIds = $customer->novaNeeds()->where('is_active', true)->pluck('id')->all();
            $customer->novaNeeds()->where('is_active', true)->update(['is_active' => false]);
            $need = NovaCustomerNeed::query()->create([
                'customer_id' => $customer->id, 'transaction_type' => $data['transaction_type'], 'source' => trim($data['source'] ?? '') ?: null, 'lifecycle_status' => 'new', 'property_type' => $data['property_type'] ?: null,
                'province_name' => trim($data['province_name']) ?: null, 'district_name' => trim($data['district_name']) ?: null,
                'ward_name' => trim($data['ward_name']) ?: null, 'budget_from' => $data['budget_from'] ?: null, 'budget_to' => $data['budget_to'] ?: null,
                'area_from' => $data['area_from'] ?: null, 'area_to' => $data['area_to'] ?: null,
                'criteria_notes' => trim($data['criteria_notes'] ?? '') ?: null, 'is_active' => true, 'created_by_user_id' => $actor->id,
            ]);
            NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => 'crm.need_saved', 'subject_type' => NovaCustomerNeed::class, 'subject_id' => $need->id, 'old_values' => ['active_need_ids' => $previousNeedIds], 'new_values' => ['customer_id' => $customer->id, 'need_id' => $need->id]]);
            return $need;
        });
    }

    public function generateMatches(User $actor, NovaCustomerNeed $need): int
    {
        $this->assertRole($actor, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']);
        $need->loadMissing('customer');
        if (! $this->customerVisible($actor, $need->customer)) throw new AuthorizationException('Khách hàng nằm ngoài phạm vi được giao.');
        // Previously generated unreviewed suggestions are re-evaluated against today's admitted inventory.
        $need->matches()->where('status', 'suggested')->update(['status' => 'stale']);
        $listings = RealEstateListing::query()->novaInventory()->where('is_sold', false)->get();
        $count = 0;
        foreach ($listings as $listing) {
            $checks = [];
            $score = 0;
            $transactionTypes = ['sale' => ['sale', 'Cần bán', 'Bán'], 'rent' => ['rent', 'Cho thuê']];
            $checks[] = ['label' => 'Đúng loại giao dịch', 'matched' => in_array(mb_strtolower(trim((string) $listing->type)), array_map('mb_strtolower', $transactionTypes[$need->transaction_type] ?? [$need->transaction_type]), true)];
            $checks[] = ['label' => 'Đúng loại bất động sản', 'matched' => ! $need->property_type || $this->same($need->property_type, $listing->property_type)];
            $checks[] = ['label' => 'Đúng tỉnh/thành', 'matched' => ! $need->province_name || $this->same($need->province_name, $listing->province_name)];
            $checks[] = ['label' => 'Đúng quận/huyện', 'matched' => ! $need->district_name || $this->same($need->district_name, $listing->district_name)];
            $price = $this->approvedPrice($listing->id);
            $withinBudget = $price !== null && (! $need->budget_from || $price >= (float) $need->budget_from) && (! $need->budget_to || $price <= (float) $need->budget_to);
            $checks[] = ['label' => 'Trong ngân sách', 'matched' => (! $need->budget_from && ! $need->budget_to) || $withinBudget];
            $checks[] = ['label' => 'Diện tích phù hợp', 'matched' => (! $need->area_from || (float) $listing->area >= (float) $need->area_from) && (! $need->area_to || (float) $listing->area <= (float) $need->area_to)];
            foreach ($checks as $check) if ($check['matched']) $score += 100 / max(count($checks), 1);
            if ($score < 50) continue;
            $match = NovaCustomerListingMatch::query()->firstOrNew(['customer_need_id' => $need->id, 'listing_id' => $listing->id]);
            if (! $match->exists || in_array($match->status, ['suggested', 'stale'], true)) {
                $match->fill(['customer_id' => $need->customer_id, 'score' => (int) round($score), 'criteria' => $checks, 'status' => 'suggested'])->save();
            }
            $count++;
        }
        if ($count > 0 && in_array($need->lifecycle_status, ['new', 'consulting'], true)) {
            $oldStatus = $need->lifecycle_status;
            $need->forceFill(['lifecycle_status' => 'matched'])->save();
            NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => 'crm.lifecycle_changed', 'subject_type' => NovaCustomerNeed::class, 'subject_id' => $need->id, 'old_values' => ['lifecycle_status' => $oldStatus], 'new_values' => ['lifecycle_status' => 'matched', 'reason' => 'matching_suggestions_created']]);
        }
        NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => 'crm.matches_generated', 'subject_type' => NovaCustomerNeed::class, 'subject_id' => $need->id, 'new_values' => ['candidate_count' => $count]]);
        return $count;
    }

    /** Create reviewable customer suggestions when an Admin admits inventory. */
    public function generateReverseMatches(User $actor, RealEstateListing $listing): int
    {
        $this->assertRole($actor, ['admin']);
        if (! RealEstateListing::query()->novaInventory()->whereKey($listing->id)->exists()) {
            throw new AuthorizationException('Reverse matching chỉ chạy với sản phẩm đã vào kho NOVA và có giá cuối được duyệt.');
        }

        $needs = NovaCustomerNeed::query()->with('customer')->where('is_active', true)
            ->whereHas('customer', fn ($query) => $query->whereNotNull('assigned_user_id'))->get();
        $price = $this->approvedPrice($listing->id);
        $count = 0;
        foreach ($needs as $need) {
            $transactionTypes = ['sale' => ['sale', 'Cần bán', 'Bán'], 'rent' => ['rent', 'Cho thuê']];
            $checks = [
                ['label' => 'Đúng loại giao dịch', 'matched' => in_array(mb_strtolower(trim((string) $listing->type)), array_map('mb_strtolower', $transactionTypes[$need->transaction_type] ?? [$need->transaction_type]), true)],
                ['label' => 'Đúng loại bất động sản', 'matched' => ! $need->property_type || $this->same($need->property_type, $listing->property_type)],
                ['label' => 'Đúng tỉnh/thành', 'matched' => ! $need->province_name || $this->same($need->province_name, $listing->province_name)],
                ['label' => 'Đúng quận/huyện', 'matched' => ! $need->district_name || $this->same($need->district_name, $listing->district_name)],
            ];
            $withinBudget = $price !== null && (! $need->budget_from || $price >= (float) $need->budget_from) && (! $need->budget_to || $price <= (float) $need->budget_to);
            $checks[] = ['label' => 'Trong ngân sách', 'matched' => (! $need->budget_from && ! $need->budget_to) || $withinBudget];
            $checks[] = ['label' => 'Diện tích phù hợp', 'matched' => (! $need->area_from || (float) $listing->area >= (float) $need->area_from) && (! $need->area_to || (float) $listing->area <= (float) $need->area_to)];
            $score = (int) round(collect($checks)->filter(fn ($check) => $check['matched'])->count() * 100 / count($checks));
            if ($score < 50) continue;

            $match = NovaCustomerListingMatch::query()->firstOrNew(['customer_need_id' => $need->id, 'listing_id' => $listing->id]);
            if ($match->exists && ! in_array($match->status, ['suggested', 'stale'], true)) continue;
            $match->fill(['customer_id' => $need->customer_id, 'score' => $score, 'criteria' => $checks, 'status' => 'suggested'])->save();
            if (in_array($need->lifecycle_status, ['new', 'consulting'], true)) {
                $oldStatus = $need->lifecycle_status;
                $need->forceFill(['lifecycle_status' => 'matched'])->save();
                NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => 'crm.lifecycle_changed', 'subject_type' => NovaCustomerNeed::class, 'subject_id' => $need->id, 'old_values' => ['lifecycle_status' => $oldStatus], 'new_values' => ['lifecycle_status' => 'matched', 'reason' => 'reverse_matching_suggestion_created']]);
            }
            $count++;
        }

        NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => 'crm.reverse_matches_generated', 'subject_type' => RealEstateListing::class, 'subject_id' => $listing->id, 'new_values' => ['suggestion_count' => $count]]);
        return $count;
    }

    public function reviewMatch(User $actor, NovaCustomerListingMatch $match, string $decision): void
    {
        $this->assertRole($actor, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']);
        if (! in_array($decision, ['confirmed', 'dismissed'], true)) {
            throw ValidationException::withMessages(['match' => 'Quyết định ghép khách không hợp lệ.']);
        }

        DB::transaction(function () use ($actor, $match, $decision): void {
            $locked = NovaCustomerListingMatch::query()
                ->with('customer')
                ->lockForUpdate()
                ->findOrFail($match->id);

            if (! $this->customerVisible($actor, $locked->customer)) {
                throw new AuthorizationException('Không có quyền cập nhật đề xuất ghép khách.');
            }
            if ($locked->status !== 'suggested') {
                throw ValidationException::withMessages(['match' => 'Chỉ đề xuất đang chờ mới được xác nhận hoặc loại.']);
            }

            $locked->forceFill(['status' => $decision, 'reviewed_by_user_id' => $actor->id, 'reviewed_at' => now()])->save();
            NovaAuditLog::query()->create([
                'actor_user_id' => $actor->id,
                'event' => 'crm.match_' . $decision,
                'subject_type' => NovaCustomerListingMatch::class,
                'subject_id' => $locked->id,
                'old_values' => ['status' => 'suggested'],
                'new_values' => ['status' => $decision],
            ]);
        });
    }

    public function markMatchIntroduced(User $actor, NovaCustomerListingMatch $match): void
    {
        $this->assertRole($actor, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']);

        DB::transaction(function () use ($actor, $match): void {
            $locked = NovaCustomerListingMatch::query()
                ->with(['customer', 'listing'])
                ->lockForUpdate()
                ->findOrFail($match->id);

            if (! $this->customerVisible($actor, $locked->customer)) {
                throw new AuthorizationException('Không có quyền cập nhật đề xuất ghép khách.');
            }
            if ($locked->status !== 'confirmed') {
                throw ValidationException::withMessages(['match' => 'Chỉ có thể ghi nhận sản phẩm đã được xác nhận phù hợp.']);
            }
            if (! RealEstateListing::query()->novaInventory()->where('is_sold', false)->whereKey($locked->listing_id)->exists()) {
                throw ValidationException::withMessages(['match' => 'Sản phẩm không còn ở kho đang bán; hãy cập nhật đề xuất trước.']);
            }

            $locked->forceFill(['status' => 'introduced'])->save();
            NovaAuditLog::query()->create([
                'actor_user_id' => $actor->id,
                'event' => 'crm.match_introduced',
                'subject_type' => NovaCustomerListingMatch::class,
                'subject_id' => $locked->id,
                'old_values' => ['status' => 'confirmed'],
                'new_values' => ['status' => 'introduced', 'customer_id' => $locked->customer_id, 'listing_id' => $locked->listing_id],
            ]);
        });
    }

    public function updateLifecycle(User $actor, NovaCustomerNeed $need, string $status): void
    {
        $this->assertRole($actor, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']);
        $need->loadMissing('customer');
        if (! $this->customerVisible($actor, $need->customer)) throw new AuthorizationException('Khách hàng nằm ngoài phạm vi được giao.');
        if (! in_array($status, NovaCustomerNeed::LIFECYCLE_STATUSES, true)) throw ValidationException::withMessages(['status' => 'Trạng thái chăm sóc không hợp lệ.']);
        $old = $need->lifecycle_status;
        $need->forceFill(['lifecycle_status' => $status])->save();
        NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => 'crm.lifecycle_changed', 'subject_type' => NovaCustomerNeed::class, 'subject_id' => $need->id, 'old_values' => ['lifecycle_status' => $old], 'new_values' => ['lifecycle_status' => $status]]);
    }

    public function createAppointment(User $actor, NovaCustomerNeed $need, array $data): NovaCustomerAppointment
    {
        $this->assertRole($actor, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']);
        $need->loadMissing('customer');
        if (! $this->customerVisible($actor, $need->customer)) throw new AuthorizationException('Khách hàng nằm ngoài phạm vi được giao.');
        $appointment = NovaCustomerAppointment::query()->create([
            'customer_id' => $need->customer_id, 'customer_need_id' => $need->id,
            'scheduled_at' => $data['scheduled_at'], 'appointment_type' => $data['appointment_type'],
            'location' => trim($data['location'] ?? '') ?: null, 'notes' => trim($data['notes'] ?? '') ?: null,
            'status' => 'scheduled', 'created_by_user_id' => $actor->id,
        ]);
        NovaAuditLog::query()->create(['actor_user_id' => $actor->id, 'event' => 'crm.appointment_scheduled', 'subject_type' => NovaCustomerAppointment::class, 'subject_id' => $appointment->id, 'new_values' => ['customer_id' => $need->customer_id, 'customer_need_id' => $need->id, 'scheduled_at' => $appointment->scheduled_at, 'type' => $appointment->appointment_type]]);
        return $appointment;
    }

    public function updateAppointmentStatus(User $actor, NovaCustomerAppointment $appointment, string $status, ?string $feedback = null): void
    {
        $this->assertRole($actor, ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']);
        if (! in_array($status, ['completed', 'cancelled'], true)) throw ValidationException::withMessages(['appointmentStatus' => 'Trạng thái lịch hẹn không hợp lệ.']);

        DB::transaction(function () use ($actor, $appointment, $status, $feedback): void {
            $locked = NovaCustomerAppointment::query()
                ->with('customer')
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            if (! $this->customerVisible($actor, $locked->customer)) throw new AuthorizationException('Khách hàng nằm ngoài phạm vi được giao.');
            if ($locked->status !== 'scheduled') {
                throw ValidationException::withMessages(['appointmentStatus' => 'Chỉ có thể cập nhật lịch hẹn đang được lên lịch.']);
            }

            $old = $locked->status;
            $hasFeedback = trim((string) $feedback) !== '';
            $locked->forceFill(['status' => $status])->save();

            if ($hasFeedback) {
                \App\Models\CustomerWork::query()->create([
                    'customer_id' => $locked->customer_id,
                    'user_id' => $actor->id,
                    'work_date' => today(),
                    'content' => trim((string) $feedback),
                    'progress' => $status === 'completed' ? 'Đã hoàn thành lịch hẹn' : 'Đã hủy lịch hẹn',
                ]);
            }

            NovaAuditLog::query()->create([
                'actor_user_id' => $actor->id,
                'event' => 'crm.appointment_status_changed',
                'subject_type' => NovaCustomerAppointment::class,
                'subject_id' => $locked->id,
                'old_values' => ['status' => $old],
                'new_values' => ['status' => $status, 'feedback_recorded' => $hasFeedback],
            ]);
        });
    }

    public function customerVisible(User $actor, Customer $customer): bool
    {
        if ($actor->hasNovaRole(['admin']) || (int) $customer->assigned_user_id === (int) $actor->id) return true;
        if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
            $branch = $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert';
            return NovaStaffRelationship::query()->where('manager_user_id', $actor->id)->where('staff_user_id', $customer->assigned_user_id)->where('branch', $branch)->where('status', 'active')->whereNull('effective_until')->exists();
        }
        return false;
    }

    private function approvedPrice(int $listingId): ?float { $row = \App\Models\NovaValuation::query()->where('listing_id', $listingId)->where('valuation_type', 'approved_final')->where('status', 'approved')->latest('reviewed_at')->first(); return $row ? (float) $row->amount : null; }
    private function same(?string $a, ?string $b): bool { return mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b)); }
    private function assertRole(User $actor, array $roles): void { if (! $actor->hasNovaRole($roles) || ! $actor->hasVerifiedNovaSession()) throw new AuthorizationException('Tài khoản không có quyền CRM NOVA.'); }
}
