<?php

namespace App\Services;

use App\Models\NovaAuditLog;
use App\Models\NovaDenyRule;
use App\Models\NovaStaffProfile;
use App\Models\RealEstateListing;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin-managed DENY rules. Narrow by design: a rule names one person or one role, one permission, and optionally one
 * product and an end date. Admin accounts can never be targeted, so the control room cannot be locked out.
 */
class NovaDenyRuleService
{
    public const PERMISSIONS = ['contact.view' => 'Xem thông tin chủ nhà', 'document.view' => 'Xem giấy tờ gốc', '*' => 'Mọi dữ liệu nhạy cảm'];
    public const DURATIONS = [0 => 'Không giới hạn', 1 => '1 ngày', 7 => '7 ngày', 30 => '30 ngày'];
    public const ROLES = ['team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'];

    /** The first in-force rule that stops $actor doing $action on $listing, or null. */
    public function match(User $actor, RealEstateListing $listing, string $action): ?NovaDenyRule
    {
        $role = $actor->novaStaffProfile?->nova_role ?? NovaStaffProfile::query()->where('user_id', $actor->id)->value('nova_role');

        return NovaDenyRule::query()->inForce()
            ->whereIn('permission', [$action, '*'])
            ->where(fn ($q) => $q->whereNull('listing_id')->orWhere('listing_id', $listing->id))
            ->where(fn ($q) => $q->where(fn ($u) => $u->where('subject_type', 'user')->where('subject_user_id', $actor->id))
                ->orWhere(fn ($r) => $r->where('subject_type', 'role')->where('subject_role', $role)))
            ->orderBy('id')->first();
    }

    public function create(User $admin, array $data): NovaDenyRule
    {
        $this->assertAdmin($admin);
        $type = (string) ($data['subject_type'] ?? '');
        $permission = (string) ($data['permission'] ?? '');
        $reason = trim((string) ($data['reason'] ?? ''));
        $days = (int) ($data['days'] ?? 0);
        if (! in_array($type, ['user', 'role'], true)) throw ValidationException::withMessages(['denySubject' => 'Hãy chọn đối tượng bị chặn.']);
        if (! array_key_exists($permission, self::PERMISSIONS)) throw ValidationException::withMessages(['denyPermission' => 'Quyền bị chặn không hợp lệ.']);
        if (! array_key_exists($days, self::DURATIONS)) throw ValidationException::withMessages(['denyDays' => 'Thời hạn không hợp lệ.']);
        if (mb_strlen($reason) < 10) throw ValidationException::withMessages(['denyReason' => 'Vui lòng nêu lý do (ít nhất 10 ký tự).']);

        $userId = null; $role = null;
        if ($type === 'user') {
            $profile = NovaStaffProfile::query()->where('user_id', (int) ($data['user_id'] ?? 0))->first();
            if (! $profile) throw ValidationException::withMessages(['denyUser' => 'Hãy chọn nhân sự.']);
            if ($profile->nova_role === 'admin') throw ValidationException::withMessages(['denyUser' => 'Không thể đặt quy tắc chặn lên tài khoản Admin.']);
            $userId = (int) $profile->user_id;
        } else {
            $role = (string) ($data['role'] ?? '');
            if (! in_array($role, self::ROLES, true)) throw ValidationException::withMessages(['denyRole' => 'Hãy chọn vai trò (không áp dụng cho Admin).']);
        }

        $listingId = null;
        $code = trim((string) ($data['listing_code'] ?? ''));
        if ($code !== '') {
            $listingId = RealEstateListing::query()->novaInventory()->where('code', $code)->value('id');
            if (! $listingId) throw ValidationException::withMessages(['denyListing' => 'Không tìm thấy sản phẩm trong kho với mã này.']);
        }

        return DB::transaction(function () use ($admin, $type, $userId, $role, $permission, $listingId, $reason, $days): NovaDenyRule {
            $rule = NovaDenyRule::query()->create([
                'subject_type' => $type, 'subject_user_id' => $userId, 'subject_role' => $role, 'permission' => $permission, 'listing_id' => $listingId,
                'reason' => $reason, 'expires_at' => $days > 0 ? now()->addDays($days) : null, 'created_by_user_id' => $admin->id,
            ]);
            $this->audit($admin, 'access.deny_rule_created', $rule, ['subject_type' => $type, 'user_id' => $userId, 'role' => $role, 'permission' => $permission, 'listing_id' => $listingId, 'expires_at' => $rule->expires_at?->toDateTimeString()], $reason);

            return $rule;
        });
    }

    public function disable(User $admin, int $ruleId, string $reason): NovaDenyRule
    {
        $this->assertAdmin($admin);
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) throw ValidationException::withMessages(['note' => 'Vui lòng nêu lý do gỡ quy tắc (ít nhất 5 ký tự).']);

        return DB::transaction(function () use ($admin, $ruleId, $reason): NovaDenyRule {
            $rule = NovaDenyRule::query()->lockForUpdate()->findOrFail($ruleId);
            if ($rule->disabled_at) throw ValidationException::withMessages(['note' => 'Quy tắc này đã được gỡ trước đó.']);
            $rule->forceFill(['disabled_at' => now(), 'disabled_by_user_id' => $admin->id, 'disabled_reason' => $reason])->save();
            $this->audit($admin, 'access.deny_rule_disabled', $rule, ['permission' => $rule->permission], $reason);

            return $rule;
        });
    }

    private function assertAdmin(User $actor): void
    {
        if (! $actor->hasNovaRole(['admin']) || ! $actor->hasActiveNovaProfile()) throw new AuthorizationException('Chỉ Admin được quản lý quy tắc chặn.');
    }

    private function audit(User $actor, string $event, NovaDenyRule $rule, array $new, ?string $reason): void
    {
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id, 'event' => $event, 'subject_type' => NovaDenyRule::class, 'subject_id' => $rule->id,
            'reason' => $reason, 'new_values' => $new, 'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(), 'created_at' => now(),
        ]);
    }
}
