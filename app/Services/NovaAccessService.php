<?php

namespace App\Services;

use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
use App\Models\NovaListingWorkflow;
use App\Models\NovaNotification;
use App\Models\NovaStaffProfile;
use App\Models\RealEstateListing;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Time-limited access to protected fields (currently: owner name and phone of an approved
 * inventory item). Policy:
 *  - the staff member who submitted/owns the source and Admin see the contact directly;
 *  - everyone else must hold an approved, unexpired, unrevoked grant;
 *  - a requester can never approve or reject their own request;
 *  - every request, decision, revocation and reveal is written to the audit log.
 */
class NovaAccessService
{
    public const ROLES = ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'];
    public const DURATIONS = [60 => '1 giờ', 240 => '4 giờ', 1440 => '24 giờ'];
    /** Original papers are the most sensitive data, so grants for them are shorter. */
    public const DOCUMENT_DURATIONS = [60 => '1 giờ', 120 => '2 giờ'];
    public const PERMISSIONS = ['contact.view' => 'Thông tin chủ nhà', 'document.view' => 'Giấy tờ gốc'];
    public const PURPOSES = [
        'introduce_customer' => 'Giới thiệu cho khách',
        'verify_information' => 'Xác minh thông tin',
        'schedule_viewing' => 'Hẹn lịch xem sản phẩm',
        'negotiate' => 'Hỗ trợ thương lượng',
    ];
    private const MAX_PENDING_PER_USER = 5;
    /** Contact reveals plus document opens one person may make per minute. */
    public const SENSITIVE_PER_MINUTE = 20;

    /** Direct visibility: Admin, or the staff member recorded as the source/owner of the listing. */
    public function hasDirectContactAccess(User $actor, NovaListingWorkflow $workflow): bool
    {
        if ($actor->hasNovaRole(['admin'])) return true;
        return in_array((int) $actor->id, array_filter([(int) $workflow->source_user_id, (int) $workflow->owner_user_id]), true);
    }

    public function activeGrant(User $actor, int $listingId, string $permission = 'contact.view'): ?NovaAccessRequest
    {
        return NovaAccessRequest::query()->where('requester_id', $actor->id)->where('listing_id', $listingId)
            ->where('permission', $permission)->activeGrant()->latest('id')->first();
    }

    public function latestRequest(User $actor, int $listingId, string $permission = 'contact.view'): ?NovaAccessRequest
    {
        return NovaAccessRequest::query()->where('requester_id', $actor->id)->where('listing_id', $listingId)
            ->where('permission', $permission)->latest('id')->first();
    }

    /** Original papers: Admin, the source/owner, or a grant made for the papers themselves (a contact grant does not open them). */
    public function canViewDocument(User $actor, RealEstateListing $listing): bool
    {
        $workflow = NovaListingWorkflow::query()->where('listing_id', $listing->id)->first();
        if (! $workflow) return false;
        return $this->hasDirectContactAccess($actor, $workflow) || $this->activeGrant($actor, $listing->id, 'document.view') !== null;
    }

    public function canViewContact(User $actor, RealEstateListing $listing): bool
    {
        $workflow = NovaListingWorkflow::query()->where('listing_id', $listing->id)->first();
        if (! $workflow) return false;
        return $this->hasDirectContactAccess($actor, $workflow) || $this->activeGrant($actor, $listing->id) !== null;
    }

    public function request(User $actor, int $listingId, int $durationMinutes, string $purpose, string $reason, string $permission = 'contact.view'): NovaAccessRequest
    {
        $this->assertStaff($actor);
        if (! array_key_exists($permission, self::PERMISSIONS)) {
            throw ValidationException::withMessages(['accessRequest' => 'Loại quyền xin không hợp lệ.']);
        }
        $durations = $permission === 'document.view' ? self::DOCUMENT_DURATIONS : self::DURATIONS;
        if (! array_key_exists($durationMinutes, $durations)) {
            throw ValidationException::withMessages(['accessForm.duration' => 'Thời hạn truy cập không hợp lệ.']);
        }
        if (! array_key_exists($purpose, self::PURPOSES)) {
            throw ValidationException::withMessages(['accessForm.purpose' => 'Mục đích sử dụng không hợp lệ.']);
        }
        $listingForPolicy = RealEstateListing::query()->novaInventory()->whereKey($listingId)->first();
        if ($listingForPolicy && ($deny = app(NovaDemoRules::class)->deny($actor, $listingForPolicy, $permission === 'document.view' ? 'document.request' : 'contact.request'))) {
            $this->auditSubject($actor, 'access.contact_denied', $listingForPolicy, ['listing_code' => $listingForPolicy->code, 'rule' => $deny['rule'], 'policy' => app(NovaDemoRules::class)->version(), 'stage' => 'request'], $deny['message']);
            throw ValidationException::withMessages(['accessRequest' => $deny['message']]);
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages(['accessForm.reason' => 'Vui lòng nêu lý do cụ thể (ít nhất 10 ký tự).']);
        }

        return DB::transaction(function () use ($actor, $listingId, $durationMinutes, $purpose, $reason, $permission) {
            $listing = RealEstateListing::query()->novaInventory()->whereKey($listingId)->lockForUpdate()->firstOrFail();
            $workflow = NovaListingWorkflow::query()->where('listing_id', $listing->id)->firstOrFail();
            if ($this->hasDirectContactAccess($actor, $workflow)) {
                throw ValidationException::withMessages(['accessRequest' => 'Bạn đã có quyền xem thông tin liên hệ của sản phẩm này.']);
            }
            // Serialise per requester so double clicks cannot create two requests.
            User::query()->whereKey($actor->id)->lockForUpdate()->first();
            if ($this->activeGrant($actor, $listing->id, $permission)) {
                throw ValidationException::withMessages(['accessRequest' => 'Bạn đang có quyền xem còn hiệu lực cho sản phẩm này.']);
            }
            if (NovaAccessRequest::query()->where('requester_id', $actor->id)->where('listing_id', $listing->id)->where('permission', $permission)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['accessRequest' => 'Yêu cầu trước của bạn đang chờ Admin duyệt.']);
            }
            if (NovaAccessRequest::query()->where('requester_id', $actor->id)->where('status', 'pending')->count() >= self::MAX_PENDING_PER_USER) {
                throw ValidationException::withMessages(['accessRequest' => 'Bạn đang có quá nhiều yêu cầu chờ duyệt. Vui lòng chờ xử lý trước khi gửi thêm.']);
            }

            $request = NovaAccessRequest::query()->create([
                'requester_id' => $actor->id, 'listing_id' => $listing->id, 'permission' => $permission,
                'purpose' => $purpose, 'reason' => $reason, 'duration_minutes' => $durationMinutes, 'status' => 'pending',
            ]);
            $this->audit($actor, 'access.requested', $request, null, [
                'listing_code' => $listing->code, 'permission' => $permission,
                'purpose' => $purpose, 'duration_minutes' => $durationMinutes,
            ], $reason);

            $admins = User::query()->whereIn('id', NovaStaffProfile::query()->where('nova_role', 'admin')->where('status', 'active')->select('user_id'))->pluck('id');
            foreach ($admins as $adminId) {
                if ((int) $adminId === (int) $actor->id) continue;
                $this->notify((int) $adminId, 'access_request', "access-request-{$request->id}-{$adminId}",
                    $permission === 'document.view' ? 'Yêu cầu xem giấy tờ gốc' : 'Yêu cầu xem thông tin chủ nhà',
                    ($actor->name ?: 'Nhân sự') . ($permission === 'document.view' ? ' xin xem giấy tờ gốc sản phẩm ' : ' xin xem thông tin liên hệ sản phẩm ') . ($listing->code ?: 'SP-' . $listing->id) . '. Mở Trung tâm bảo mật để duyệt.');
            }
            return $request;
        });
    }

    public function cancel(User $actor, int $requestId): NovaAccessRequest
    {
        $this->assertStaff($actor);
        return DB::transaction(function () use ($actor, $requestId) {
            $request = NovaAccessRequest::query()->lockForUpdate()->findOrFail($requestId);
            if ((int) $request->requester_id !== (int) $actor->id) throw new AuthorizationException('Chỉ người gửi mới được hủy yêu cầu.');
            if ($request->status !== 'pending') throw ValidationException::withMessages(['accessRequest' => 'Yêu cầu này đã được xử lý.']);
            $request->forceFill(['status' => 'cancelled'])->save();
            $this->audit($actor, 'access.cancelled', $request, ['status' => 'pending'], ['status' => 'cancelled'], null);
            return $request;
        });
    }

    public function approve(User $actor, int $requestId, string $note = ''): NovaAccessRequest
    {
        $this->assertAdmin($actor);
        return DB::transaction(function () use ($actor, $requestId, $note) {
            $request = NovaAccessRequest::query()->lockForUpdate()->findOrFail($requestId);
            $this->assertReviewable($actor, $request);
            $expires = now()->addMinutes((int) $request->duration_minutes);
            $request->forceFill([
                'status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_at' => now(),
                'review_note' => trim($note) ?: null, 'expires_at' => $expires,
            ])->save();
            $this->audit($actor, 'access.approved', $request, ['status' => 'pending'], [
                'status' => 'approved', 'expires_at' => $expires->toIso8601String(), 'requester_id' => $request->requester_id,
            ], $note ?: $request->reason);
            $this->notify((int) $request->requester_id, 'access_decision', "access-decision-{$request->id}",
                $request->permission === 'document.view' ? 'Yêu cầu xem giấy tờ gốc đã được duyệt' : 'Yêu cầu xem thông tin chủ nhà đã được duyệt',
                ($request->permission === 'document.view' ? 'Bạn có thể mở giấy tờ gốc đến ' : 'Bạn có thể xem thông tin liên hệ đến ') . $expires->format('H:i d/m/Y') . '. Quyền tự hết hạn sau thời điểm này.');
            return $request;
        });
    }

    public function reject(User $actor, int $requestId, string $note): NovaAccessRequest
    {
        $this->assertAdmin($actor);
        $note = trim($note);
        if (mb_strlen($note) < 5) throw ValidationException::withMessages(['reviewNote' => 'Vui lòng nêu lý do từ chối (ít nhất 5 ký tự).']);
        return DB::transaction(function () use ($actor, $requestId, $note) {
            $request = NovaAccessRequest::query()->lockForUpdate()->findOrFail($requestId);
            $this->assertReviewable($actor, $request);
            $request->forceFill(['status' => 'rejected', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $note])->save();
            $this->audit($actor, 'access.rejected', $request, ['status' => 'pending'], ['status' => 'rejected', 'requester_id' => $request->requester_id], $note);
            $this->notify((int) $request->requester_id, 'access_decision', "access-decision-{$request->id}",
                'Yêu cầu xem thông tin chủ nhà bị từ chối', 'Lý do: ' . $note);
            return $request;
        });
    }

    public function revoke(User $actor, int $requestId, string $reason): NovaAccessRequest
    {
        $this->assertAdmin($actor);
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) throw ValidationException::withMessages(['reviewNote' => 'Vui lòng nêu lý do thu hồi (ít nhất 5 ký tự).']);
        return DB::transaction(function () use ($actor, $requestId, $reason) {
            $request = NovaAccessRequest::query()->lockForUpdate()->findOrFail($requestId);
            if (! $request->isActiveGrant()) throw ValidationException::withMessages(['accessRequest' => 'Quyền này không còn hiệu lực để thu hồi.']);
            $request->forceFill(['revoked_by' => $actor->id, 'revoked_at' => now(), 'revoke_reason' => $reason])->save();
            $this->audit($actor, 'access.revoked', $request, ['state' => 'active'], ['state' => 'revoked', 'requester_id' => $request->requester_id], $reason);
            $this->notify((int) $request->requester_id, 'access_decision', "access-revoked-{$request->id}",
                'Quyền xem thông tin chủ nhà đã bị thu hồi', 'Lý do: ' . $reason);
            return $request;
        });
    }

    /**
     * Returns the protected contact fields and records the reveal. Throws when the actor
     * has neither direct access nor an active grant, so a forged Livewire call gets nothing.
     */
    public function revealContact(User $actor, int $listingId): array
    {
        $this->assertStaff($actor);
        $listing = RealEstateListing::query()->novaInventory()->whereKey($listingId)->firstOrFail();
        $workflow = NovaListingWorkflow::query()->where('listing_id', $listing->id)->firstOrFail();
        $this->throttleSensitive($actor, $listing, 'contact');
        if ($deny = app(NovaDemoRules::class)->deny($actor, $listing, 'contact.view')) {
            $this->auditSubject($actor, 'access.contact_denied', $listing, ['listing_code' => $listing->code, 'rule' => $deny['rule'], 'policy' => app(NovaDemoRules::class)->version()], $deny['message']);
            throw new AuthorizationException($deny['message']);
        }
        $grant = $this->hasDirectContactAccess($actor, $workflow) ? null : $this->activeGrant($actor, $listing->id);
        if (! $this->hasDirectContactAccess($actor, $workflow) && ! $grant) {
            $this->auditSubject($actor, 'access.contact_denied', $listing, ['listing_code' => $listing->code], 'Không có quyền xem thông tin liên hệ.');
            throw new AuthorizationException('Bạn chưa có quyền xem thông tin liên hệ của sản phẩm này.');
        }
        $this->auditSubject($actor, 'access.contact_viewed', $listing, [
            'listing_code' => $listing->code, 'via' => $grant ? 'grant' : 'direct', 'grant_id' => $grant?->id,
        ] + (app(NovaDemoRules::class)->enabled() ? ['policy' => app(NovaDemoRules::class)->version()] : []), null);
        return ['name' => $workflow->owner_name, 'phone' => $workflow->owner_phone, 'expires_at' => $grant?->expires_at];
    }

    /**
     * Caps how fast one person can pull protected data (contact details, original papers), so a stolen session or a
     * script cannot harvest the warehouse. Hitting the cap is audited and feeds the security alerts.
     */
    public function throttleSensitive(User $actor, RealEstateListing $listing, string $what): void
    {
        $key = 'nova-sensitive:' . $actor->id;
        if (RateLimiter::tooManyAttempts($key, self::SENSITIVE_PER_MINUTE)) {
            if (Cache::add($key . ':logged', 1, 60)) {
                $this->auditSubject($actor, 'access.rate_limited', $listing, ['listing_code' => $listing->code, 'target' => $what], 'Thao tác xem dữ liệu nhạy cảm quá nhanh.');
            }
            throw new AuthorizationException('Bạn đang thao tác quá nhanh. Vui lòng chờ một phút rồi thử lại.');
        }
        RateLimiter::hit($key, 60);
    }

    /** PDF originals attached at intake. Paths never leave the server; screens only see the index in this list. @return list<string> */
    public static function documentPaths(?NovaListingWorkflow $workflow): array
    {
        $paths = (array) ($workflow?->getAttribute('media_paths') ?? []);
        return array_values(array_filter($paths, fn ($p) => is_string($p) && str_starts_with($p, 'nova/intakes/') && ! str_contains($p, '..') && strtolower(pathinfo($p, PATHINFO_EXTENSION)) === 'pdf'));
    }

    public static function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) < 7) return '••• ••• •••';
        return substr($digits, 0, 2) . '•• ••• ' . substr($digits, -3);
    }

    private function assertReviewable(User $actor, NovaAccessRequest $request): void
    {
        if ($request->status !== 'pending') throw ValidationException::withMessages(['accessRequest' => 'Yêu cầu này đã được xử lý.']);
        if ((int) $request->requester_id === (int) $actor->id) throw new AuthorizationException('Người gửi không được tự duyệt yêu cầu của mình.');
    }

    private function assertStaff(User $actor): void
    {
        if (! $actor->hasNovaRole(self::ROLES) || ! $actor->hasVerifiedNovaSession()) throw new AuthorizationException('Không có quyền thực hiện thao tác này.');
    }

    private function assertAdmin(User $actor): void
    {
        if (! $actor->hasNovaRole(['admin']) || ! $actor->hasVerifiedNovaSession()) throw new AuthorizationException('Chỉ Admin được xử lý yêu cầu truy cập.');
    }

    private function notify(int $recipientId, string $type, string $dedupeKey, string $title, string $body): void
    {
        NovaNotification::query()->firstOrCreate(['dedupe_key' => $dedupeKey], [
            'recipient_user_id' => $recipientId, 'task_id' => null, 'type' => $type, 'title' => $title, 'body' => $body,
        ]);
    }

    private function audit(User $actor, string $event, NovaAccessRequest $request, ?array $old, array $new, ?string $reason): void
    {
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id, 'event' => $event, 'subject_type' => NovaAccessRequest::class, 'subject_id' => $request->id,
            'reason' => trim((string) $reason) ?: null, 'old_values' => $old, 'new_values' => $new,
            'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(),
        ]);
    }

    private function auditSubject(User $actor, string $event, RealEstateListing $listing, array $new, ?string $reason): void
    {
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id, 'event' => $event, 'subject_type' => RealEstateListing::class, 'subject_id' => $listing->id,
            'reason' => $reason, 'new_values' => $new, 'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(),
        ]);
    }
}
