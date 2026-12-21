<?php

namespace App\Services;

use App\Models\NovaAuditLog;
use App\Models\NovaNotification;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lists and revokes sign-in sessions stored in the `sessions` table.
 * A session id is a credential: it is never sent to the browser. Screens only see an HMAC handle that cannot be reversed.
 */
class NovaSessionService
{
    public function handle(string $sessionId): string
    {
        return substr(hash_hmac('sha256', $sessionId, (string) config('app.key')), 0, 24);
    }

    /** @return Collection<int, array<string, mixed>> */
    public function listFor(User $user, ?string $currentId): Collection
    {
        return $this->activeRows()->where('user_id', $user->id)->orderByDesc('last_activity')->get()
            ->map(fn ($row) => $this->present($row, $currentId));
    }

    /** @return Collection<int, array<string, mixed>> Admin view: every staff member's live sessions. */
    public function listAll(?string $currentId, int $limit = 60): Collection
    {
        $rows = $this->activeRows()->join('nova_staff_profiles as p', 'p.user_id', '=', 'sessions.user_id')->join('users as u', 'u.id', '=', 'sessions.user_id')
            ->select('sessions.*', 'u.name as user_name', 'p.staff_code', 'p.nova_role')->orderByDesc('sessions.last_activity')->limit($limit)->get();
        return $rows->map(fn ($row) => $this->present($row, $currentId) + ['user_id' => (int) $row->user_id, 'user_name' => $row->user_name, 'staff_code' => $row->staff_code, 'role' => $row->nova_role]);
    }

    public function revoke(User $actor, int $targetUserId, string $handle, ?string $currentId, ?string $reason = null): void
    {
        $own = $targetUserId === (int) $actor->id;
        if (! $own && ! $actor->hasNovaRole(['admin'])) throw new AuthorizationException('Chỉ Admin được thu hồi phiên của người khác.');
        $reason = trim((string) $reason);
        if (! $own && mb_strlen($reason) < 5) throw ValidationException::withMessages(['reason' => 'Vui lòng nêu lý do thu hồi (ít nhất 5 ký tự).']);

        $row = $this->activeRows()->where('user_id', $targetUserId)->get()->first(fn ($r) => hash_equals($this->handle($r->id), $handle));
        if (! $row) throw ValidationException::withMessages(['session' => 'Phiên này không còn hiệu lực hoặc đã được đăng xuất.']);
        if ($currentId !== null && hash_equals($row->id, $currentId)) throw ValidationException::withMessages(['session' => 'Đây là phiên bạn đang dùng. Hãy dùng nút Đăng xuất để thoát.']);

        DB::transaction(function () use ($actor, $row, $own, $reason, $targetUserId): void {
            DB::table('sessions')->where('id', $row->id)->delete();
            $this->audit($actor, $own ? 'session.revoked_own' : 'session.revoked_by_admin', $targetUserId, ['device' => self::describe($row->user_agent), 'ip' => $row->ip_address], $own ? null : $reason);
            if (! $own) $this->notify($targetUserId, 'Một phiên đăng nhập của bạn đã bị Admin thu hồi', 'Thiết bị: ' . self::describe($row->user_agent) . '. Lý do: ' . $reason . '. Nếu bạn không nhận ra thiết bị này, hãy đổi mật khẩu với Admin.');
        });
    }

    /** Admin signs another person out of every device at once (lost phone, suspected leak). */
    public function revokeAllOf(User $actor, int $targetUserId, string $reason): int
    {
        if (! $actor->hasNovaRole(['admin'])) throw new AuthorizationException('Chỉ Admin được thu hồi phiên của người khác.');
        if ($targetUserId === (int) $actor->id) throw ValidationException::withMessages(['session' => 'Hãy dùng nút Đăng xuất hoặc "Đăng xuất thiết bị khác" cho tài khoản của bạn.']);
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) throw ValidationException::withMessages(['reason' => 'Vui lòng nêu lý do thu hồi (ít nhất 5 ký tự).']);

        return DB::transaction(function () use ($actor, $targetUserId, $reason): int {
            $count = DB::table('sessions')->where('user_id', $targetUserId)->delete();
            if ($count > 0) {
                $this->audit($actor, 'session.revoked_all_by_admin', $targetUserId, ['count' => $count], $reason);
                $this->notify($targetUserId, 'Mọi phiên đăng nhập của bạn đã bị Admin thu hồi', 'Lý do: ' . $reason . '. Hãy đăng nhập lại; nếu bạn không nhận ra nguyên nhân, hãy đổi mật khẩu với Admin.');
            }
            return $count;
        });
    }

    /** Sign the user out everywhere except the session they are using now. */
    public function revokeOthers(User $actor, string $currentId): int
    {
        return DB::transaction(function () use ($actor, $currentId): int {
            $count = DB::table('sessions')->where('user_id', $actor->id)->where('id', '!=', $currentId)->delete();
            if ($count > 0) $this->audit($actor, 'session.revoked_others', (int) $actor->id, ['count' => $count], null);
            return $count;
        });
    }

    public static function describe(?string $userAgent): string
    {
        $ua = (string) $userAgent;
        $browser = match (true) {
            str_contains($ua, 'coc_coc') => 'Cốc Cốc', str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox', str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari', default => 'Trình duyệt khác',
        };
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android', str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Mac OS') => 'macOS', str_contains($ua, 'Linux') => 'Linux', default => 'Thiết bị khác',
        };
        return $browser . ' · ' . $os;
    }

    private function activeRows()
    {
        return DB::table('sessions')->where('sessions.last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp);
    }

    /** @return array<string, mixed> */
    private function present(object $row, ?string $currentId): array
    {
        return [
            'handle' => $this->handle($row->id), 'device' => self::describe($row->user_agent), 'ip' => $row->ip_address,
            'last_active' => \Illuminate\Support\Carbon::createFromTimestamp((int) $row->last_activity), 'current' => $currentId !== null && hash_equals($row->id, $currentId),
        ];
    }

    private function audit(User $actor, string $event, int $targetUserId, array $new, ?string $reason): void
    {
        NovaAuditLog::query()->create([
            'actor_user_id' => $actor->id, 'event' => $event, 'subject_type' => User::class, 'subject_id' => $targetUserId,
            'reason' => $reason, 'new_values' => $new, 'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(), 'created_at' => now(),
        ]);
    }

    private function notify(int $recipientId, string $title, string $body): void
    {
        NovaNotification::query()->create(['recipient_user_id' => $recipientId, 'task_id' => null, 'type' => 'security', 'title' => $title, 'body' => $body, 'dedupe_key' => 'session-revoked:' . Str::uuid()]);
    }
}
