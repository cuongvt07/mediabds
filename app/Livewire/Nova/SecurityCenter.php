<?php

namespace App\Livewire\Nova;

use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
use App\Models\NovaPasswordResetRequest;
use App\Models\NovaStaffProfile;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Services\NovaAccessService;
use App\Services\NovaSessionService;
use App\Services\NovaStaffManagementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin hub for protected-data access: review requests, watch live grants, revoke, read history. */
class SecurityCenter extends Component
{
    use WithPagination;

    public string $tab = 'pending';
    public string $note = '';
    public ?int $actingOn = null;
    public string $message = '';
    public string $error = '';
    public ?string $actingSession = null;
    public ?int $actingSessionUser = null;
    public ?string $actingAlert = null;
    public bool $showAcked = false;
    public ?int $resetStaffId = null;
    public ?int $dismissRequestId = null;
    public bool $identityChecked = false;
    public string $tempPassword = '';
    public string $tempPasswordFor = '';
    public string $denyType = 'user';
    public string $denyUserId = '';
    public string $denyRole = '';
    public string $denyPermission = 'contact.view';
    public string $denyListing = '';
    public int $denyDays = 7;
    public string $denyReason = '';
    public ?int $disablingRuleId = null;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function setTab(string $tab): void
    {
        $this->authorizeAdmin();
        abort_unless(in_array($tab, ['pending', 'active', 'history', 'alerts', 'sessions', 'resets', 'deny', 'policy'], true) && ($tab !== 'policy' || app(\App\Services\NovaDemoRules::class)->enabled()), 404);
        $this->tab = $tab;
        $this->reset(['note', 'actingOn', 'message', 'error', 'actingSession', 'actingSessionUser', 'resetStaffId', 'dismissRequestId', 'identityChecked', 'tempPassword', 'tempPasswordFor', 'disablingRuleId']);
        $this->resetValidation();
        $this->resetPage();
    }

    public function startAction(int $requestId): void
    {
        $this->authorizeAdmin();
        $this->actingOn = $requestId;
        $this->note = '';
        $this->error = '';
        $this->resetValidation();
    }

    public function cancelAction(): void
    {
        $this->reset(['actingOn', 'note']);
        $this->resetValidation();
    }

    public function decide(int $requestId, string $decision, NovaAccessService $service): void
    {
        $this->authorizeAdmin();
        abort_unless(in_array($decision, ['approve', 'reject', 'revoke'], true), 404);
        $this->message = '';
        $this->error = '';
        try {
            match ($decision) {
                'approve' => $service->approve(auth()->user(), $requestId, $this->note),
                'reject' => $service->reject(auth()->user(), $requestId, $this->note),
                'revoke' => $service->revoke(auth()->user(), $requestId, $this->note),
            };
            $this->message = match ($decision) {
                'approve' => 'Đã duyệt yêu cầu. Quyền xem bắt đầu có hiệu lực ngay và tự hết hạn.',
                'reject' => 'Đã từ chối yêu cầu.',
                'revoke' => 'Đã thu hồi quyền xem. Hiệu lực chấm dứt ngay ở lần tải tiếp theo của người dùng.',
            };
            $this->reset(['actingOn', 'note']);
        } catch (AuthorizationException $exception) {
            $this->error = $exception->getMessage();
        } catch (ValidationException $exception) {
            $first = collect($exception->errors())->flatten()->first();
            $this->error = $first;
        }
    }

    public function startSessionRevoke(int $userId, string $handle): void
    {
        $this->authorizeAdmin();
        $this->actingSession = $handle;
        $this->actingSessionUser = $userId;
        $this->note = '';
        $this->error = $this->message = '';
        $this->resetValidation();
    }

    public function createDenyRule(\App\Services\NovaDenyRuleService $service): void
    {
        $this->authorizeAdmin();
        $this->error = $this->message = '';
        $this->resetValidation();
        try {
            $service->create(auth()->user(), ['subject_type' => $this->denyType, 'user_id' => (int) $this->denyUserId, 'role' => $this->denyRole, 'permission' => $this->denyPermission,
                'listing_code' => $this->denyListing, 'days' => $this->denyDays, 'reason' => $this->denyReason]);
            $this->message = 'Đã đặt quy tắc chặn. Có hiệu lực ngay ở lần truy cập kế tiếp và được ghi nhật ký.';
            $this->reset(['denyUserId', 'denyRole', 'denyListing', 'denyReason']);
        } catch (AuthorizationException $e) { abort(403, $e->getMessage()); }
        catch (ValidationException $e) { foreach ($e->errors() as $field => $messages) $this->addError($field, $messages[0]); }
    }

    public function startDisableRule(int $ruleId): void
    {
        $this->authorizeAdmin();
        abort_unless(\App\Models\NovaDenyRule::query()->inForce()->whereKey($ruleId)->exists(), 404);
        $this->disablingRuleId = $ruleId;
        $this->note = '';
        $this->error = $this->message = '';
        $this->resetValidation();
    }

    public function confirmDisableRule(\App\Services\NovaDenyRuleService $service): void
    {
        $this->authorizeAdmin();
        abort_unless($this->disablingRuleId, 404);
        try {
            $service->disable(auth()->user(), $this->disablingRuleId, $this->note);
            $this->message = 'Đã gỡ quy tắc chặn. Lịch sử vẫn được giữ.';
            $this->reset(['disablingRuleId', 'note']);
        } catch (AuthorizationException $e) { abort(403, $e->getMessage()); }
        catch (ValidationException $e) { $this->error = collect($e->errors())->flatten()->first(); }
    }

    public function cancelDisableRule(): void
    {
        $this->reset(['disablingRuleId', 'note']);
        $this->resetValidation();
    }

    public function startSessionRevokeAll(int $userId): void
    {
        $this->authorizeAdmin();
        abort_unless($userId !== (int) auth()->id() && NovaStaffProfile::query()->where('user_id', $userId)->exists(), 404);
        $this->actingSession = 'all';
        $this->actingSessionUser = $userId;
        $this->note = '';
        $this->error = $this->message = '';
        $this->resetValidation();
    }

    public function cancelSessionRevoke(): void
    {
        $this->reset(['actingSession', 'actingSessionUser', 'note']);
        $this->resetValidation();
    }

    public function confirmSessionRevoke(NovaSessionService $service): void
    {
        $this->authorizeAdmin();
        abort_unless($this->actingSession && $this->actingSessionUser, 404);
        $this->error = $this->message = '';
        try {
            if ($this->actingSession === 'all') {
                $count = $service->revokeAllOf(auth()->user(), $this->actingSessionUser, $this->note);
                $this->message = $count > 0 ? "Đã thu hồi {$count} phiên. Người dùng bị đăng xuất khỏi mọi thiết bị và nhận thông báo." : 'Người này không còn phiên nào đang hoạt động.';
                $this->reset(['actingSession', 'actingSessionUser', 'note']);
                return;
            }
            $service->revoke(auth()->user(), $this->actingSessionUser, $this->actingSession, session()->getId(), $this->note);
            $this->message = 'Đã thu hồi phiên. Người dùng bị đăng xuất ở lần tải trang tiếp theo và nhận thông báo.';
            $this->reset(['actingSession', 'actingSessionUser', 'note']);
        } catch (AuthorizationException $e) { abort(403, $e->getMessage()); }
        catch (ValidationException $e) { $this->error = collect($e->errors())->flatten()->first(); }
    }

    public function startReset(int|string $staffUserId): void
    {
        $this->authorizeAdmin();
        $staffUserId = (int) $staffUserId;
        if ($staffUserId === 0) return;
        abort_unless($staffUserId !== (int) auth()->id() && NovaStaffProfile::query()->where('user_id', $staffUserId)->whereIn('status', ['active', 'training', 'suspended'])->exists(), 404);
        $this->reset(['dismissRequestId', 'identityChecked', 'tempPassword', 'tempPasswordFor']);
        $this->resetStaffId = $staffUserId;
        $this->note = '';
        $this->error = $this->message = '';
        $this->resetValidation();
    }

    public function cancelReset(): void
    {
        $this->reset(['resetStaffId', 'identityChecked', 'note']);
        $this->resetValidation();
    }

    public function confirmReset(NovaStaffManagementService $service): void
    {
        $this->authorizeAdmin();
        abort_unless($this->resetStaffId, 404);
        $this->error = $this->message = '';
        if (! $this->identityChecked) {
            $this->error = 'Hãy xác nhận bạn đã kiểm tra danh tính người này bằng kênh khác trước khi cấp mật khẩu.';
            return;
        }
        try {
            $this->tempPassword = $service->resetPasswordByAdmin(auth()->user(), $this->resetStaffId, $this->note);
            $this->tempPasswordFor = (string) NovaStaffProfile::query()->where('user_id', $this->resetStaffId)->with('user:id,name')->first()?->user?->name . ' · ' . NovaStaffProfile::query()->where('user_id', $this->resetStaffId)->value('staff_code');
            $this->reset(['resetStaffId', 'identityChecked', 'note']);
        } catch (AuthorizationException $e) { abort(403, $e->getMessage()); }
        catch (ValidationException $e) { $this->error = collect($e->errors())->flatten()->first(); }
    }

    /** The temporary password exists only in this component's state until Admin confirms they have passed it on. */
    public function clearTempPassword(): void
    {
        $this->authorizeAdmin();
        $this->reset(['tempPassword', 'tempPasswordFor']);
        $this->message = 'Đã ẩn mật khẩu tạm. Người dùng sẽ phải đổi mật khẩu ngay khi đăng nhập.';
    }

    public function startDismiss(int $requestId): void
    {
        $this->authorizeAdmin();
        abort_unless(NovaPasswordResetRequest::query()->whereKey($requestId)->where('status', 'pending')->exists(), 404);
        $this->reset(['resetStaffId', 'identityChecked']);
        $this->dismissRequestId = $requestId;
        $this->note = '';
        $this->error = $this->message = '';
        $this->resetValidation();
    }

    public function cancelDismiss(): void
    {
        $this->reset(['dismissRequestId', 'note']);
    }

    public function confirmDismiss(NovaStaffManagementService $service): void
    {
        $this->authorizeAdmin();
        abort_unless($this->dismissRequestId, 404);
        $this->error = $this->message = '';
        try {
            $service->dismissResetRequest(auth()->user(), $this->dismissRequestId, $this->note);
            $this->message = 'Đã bỏ qua yêu cầu và ghi vào nhật ký.';
            $this->reset(['dismissRequestId', 'note']);
        } catch (AuthorizationException $e) { abort(403, $e->getMessage()); }
        catch (ValidationException $e) { $this->error = collect($e->errors())->flatten()->first(); }
    }

    public function startAlertAck(string $key): void
    {
        $this->authorizeAdmin();
        abort_unless($this->alerts()->contains(fn ($a) => $a['key'] === $key && ! $a['acked']), 404);
        $this->actingAlert = $key;
        $this->note = '';
        $this->error = $this->message = '';
        $this->resetValidation();
    }

    public function cancelAlertAck(): void
    {
        $this->reset(['actingAlert', 'note']);
        $this->resetValidation();
    }

    public function confirmAlertAck(): void
    {
        $this->authorizeAdmin();
        abort_unless($this->actingAlert, 404);
        $this->error = $this->message = '';
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], ['note.required' => 'Hãy ghi ngắn gọn cách bạn đã xử lý hoặc lý do bỏ qua.', 'note.min' => 'Ghi chú cần ít nhất 5 ký tự.', 'note.max' => 'Ghi chú tối đa 500 ký tự.'], ['note' => 'ghi chú']);

        // Take the alert from a fresh computation, never from client input, so up_to reflects the real latest activity.
        $alert = $this->alerts()->first(fn ($a) => $a['key'] === $this->actingAlert && ! $a['acked']);
        abort_unless($alert, 404);

        NovaAuditLog::query()->create([
            'actor_user_id' => auth()->id(), 'event' => 'security.alert_acknowledged', 'subject_type' => $alert['actor_id'] ? User::class : null, 'subject_id' => $alert['actor_id'],
            'reason' => trim($this->note), 'new_values' => ['key' => $alert['key'], 'title' => $alert['title'], 'up_to' => $alert['last_at'], 'subject' => $alert['actor_name'] ?? $alert['code'] ?? null],
            'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(), 'created_at' => now(),
        ]);
        $this->message = 'Đã đánh dấu đã xử lý. Nếu có thêm hoạt động đáng ngờ mới sau thời điểm này, cảnh báo sẽ tự hiện lại.';
        $this->reset(['actingAlert', 'note']);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->hasNovaRole(['admin']) && auth()->user()->hasVerifiedNovaSession(), 403);
    }

    /**
     * Rule-based alerts computed from the audit log. Thresholds are deliberately plain; they flag, they never block.
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function alerts()
    {
        $day = now()->subDay();
        $hour = now()->subHour();
        $alerts = collect();
        $grouped = fn (string $event, $since, int $min) => NovaAuditLog::query()->where('event', $event)->where('created_at', '>=', $since)->whereNotNull('actor_user_id')
            ->selectRaw('actor_user_id, count(*) as total, max(created_at) as last_at')->groupBy('actor_user_id')->havingRaw('count(*) >= ?', [$min])->get();

        $rules = [
            ['access.contact_denied', $day, 3, 'high', 'Nhiều lần bị chặn khi xem thông tin chủ nhà', 'lần trong 24 giờ'],
            ['access.contact_viewed', $day, 8, 'medium', 'Xem thông tin chủ nhà nhiều bất thường', 'lượt trong 24 giờ'],
            ['listing.inventory_viewed', $hour, 40, 'medium', 'Xem chi tiết sản phẩm hàng loạt', 'lượt trong 1 giờ'],
            ['access.document_denied', $day, 3, 'high', 'Nhiều lần bị chặn khi mở giấy tờ gốc', 'lần trong 24 giờ'],
            ['access.document_viewed', $day, 10, 'medium', 'Mở giấy tờ gốc nhiều bất thường', 'lượt trong 24 giờ'],
            ['access.rate_limited', $day, 1, 'high', 'Thao tác xem dữ liệu nhạy cảm quá nhanh (bị chặn)', 'lần trong 24 giờ'],
            ['crm.customer_phone_viewed', $day, 30, 'medium', 'Xem số điện thoại khách hàng nhiều bất thường', 'lượt trong 24 giờ'],
            ['crm.customer_phone_rate_limited', $day, 1, 'high', 'Xem số điện thoại khách quá nhanh (bị chặn)', 'lần trong 24 giờ'],
            ['auth.login.account_locked', $day, 1, 'high', 'Tài khoản bị tạm khóa do nhập sai mật khẩu', 'lần trong 24 giờ'],
        ];
        foreach ($rules as [$event, $since, $min, $severity, $title, $unit]) {
            foreach ($grouped($event, $since, $min) as $row) {
                $alerts->push(['key' => sha1($event . '|' . $row->actor_user_id), 'severity' => $severity, 'title' => $title, 'actor_id' => (int) $row->actor_user_id, 'detail' => $row->total . ' ' . $unit, 'last_at' => $row->last_at]);
            }
        }

        $ips = NovaAuditLog::query()->where('event', 'auth.login.succeeded')->where('created_at', '>=', $day)->whereNotNull('actor_user_id')
            ->selectRaw('actor_user_id, count(distinct ip_address) as ips, max(created_at) as last_at')->groupBy('actor_user_id')->havingRaw('count(distinct ip_address) >= 5')->get();
        foreach ($ips as $row) {
            $alerts->push(['key' => sha1('multi_ip|' . $row->actor_user_id), 'severity' => 'medium', 'title' => 'Đăng nhập từ nhiều địa chỉ IP khác nhau', 'actor_id' => (int) $row->actor_user_id, 'detail' => $row->ips . ' địa chỉ IP trong 24 giờ', 'last_at' => $row->last_at]);
        }

        $codes = NovaAuditLog::query()->whereIn('event', ['auth.login.failed', 'auth.login.locked'])->where('created_at', '>=', $hour)
            ->selectRaw("json_unquote(json_extract(new_values, '$.staff_code')) as code, count(*) as total, max(created_at) as last_at")->groupBy('code')->havingRaw('count(*) >= 5')->get();
        foreach ($codes as $row) {
            $alerts->push(['key' => sha1('failed_code|' . $row->code), 'severity' => 'high', 'title' => 'Đăng nhập sai nhiều lần', 'actor_id' => null, 'code' => $row->code, 'detail' => $row->total . ' lần thất bại hoặc bị khóa trong 1 giờ', 'last_at' => $row->last_at]);
        }

        $byIp = NovaAuditLog::query()->whereIn('event', ['auth.login.failed', 'auth.login.locked'])->where('created_at', '>=', $hour)->whereNotNull('ip_address')
            ->selectRaw('ip_address, count(*) as total, count(distinct json_unquote(json_extract(new_values, \'$.staff_code\'))) as codes, max(created_at) as last_at')->groupBy('ip_address')->havingRaw('count(*) >= 10')->get();
        foreach ($byIp as $row) {
            $alerts->push(['key' => sha1('failed_ip|' . $row->ip_address), 'severity' => 'high', 'title' => 'Một địa chỉ IP thử đăng nhập sai nhiều lần', 'actor_id' => null, 'code' => 'IP ' . $row->ip_address, 'detail' => $row->total . ' lần thất bại hoặc bị khóa, ' . $row->codes . ' mã khác nhau, trong 1 giờ', 'last_at' => $row->last_at]);
        }

        // An acknowledgement covers activity up to the moment it was made; newer activity re-opens the alert.
        $acks = NovaAuditLog::query()->with('actor:id,name')->where('event', 'security.alert_acknowledged')->where('created_at', '>=', now()->subDays(2))
            ->orderBy('id')->get()->keyBy(fn ($log) => $log->new_values['key'] ?? '');

        $names = User::query()->whereIn('id', $alerts->pluck('actor_id')->filter()->unique())->pluck('name', 'id');
        return $alerts->map(function ($a) use ($acks, $names) {
            $ack = $acks->get($a['key']);
            $acked = $ack && strcmp((string) ($ack->new_values['up_to'] ?? ''), (string) $a['last_at']) >= 0;
            return $a + [
                'actor_name' => $a['actor_id'] ? ($names[$a['actor_id']] ?? 'Nhân sự đã xóa') : null,
                'acked' => $acked, 'acked_by' => $acked ? ($ack->actor?->name ?: 'Admin đã xóa') : null,
                'acked_at' => $acked ? $ack->created_at : null, 'acked_reason' => $acked ? $ack->reason : null,
            ];
        })
            ->sortBy([fn ($a, $b) => $a['acked'] <=> $b['acked'], fn ($a, $b) => ($a['severity'] === 'high' ? 0 : 1) <=> ($b['severity'] === 'high' ? 0 : 1), fn ($a, $b) => strcmp((string) $b['last_at'], (string) $a['last_at'])])->values();
    }

    public function render()
    {
        $this->authorizeAdmin();
        $alerts = $this->alerts();
        $base = NovaAccessRequest::query()->with(['requester:id,name', 'reviewer:id,name', 'revoker:id,name', 'listing:id,code,title']);

        $stats = [
            'pending' => NovaAccessRequest::query()->where('status', 'pending')->count(),
            'active' => NovaAccessRequest::query()->activeGrant()->count(),
            'expiring' => NovaAccessRequest::query()->activeGrant()->where('expires_at', '<=', now()->addHour())->count(),
            'views24h' => NovaAuditLog::query()->where('event', 'access.contact_viewed')->where('created_at', '>=', now()->subDay())->count(),
            'denied24h' => NovaAuditLog::query()->where('event', 'access.contact_denied')->where('created_at', '>=', now()->subDay())->count(),
        ];

        $stats['staff_active'] = NovaStaffProfile::query()->where('status', 'active')->count();
        $stats['sessions_live'] = DB::table('sessions')->join('nova_staff_profiles as p', 'p.user_id', '=', 'sessions.user_id')
            ->where('sessions.last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)->count();
        $stats['alerts_high'] = $alerts->where('acked', false)->where('severity', 'high')->count();
        $stats['locked'] = NovaStaffProfile::query()->where('locked_until', '>', now())->count();
        $stats['resets'] = NovaPasswordResetRequest::query()->where('status', 'pending')->count();
        $stats['alerts'] = $alerts->where('acked', false)->count();
        $stats['alerts_acked'] = $alerts->where('acked', true)->count();
        $sessions = $this->tab === 'sessions' ? app(NovaSessionService::class)->listAll(session()->getId()) : collect();
        $rows = match ($this->tab) {
            'alerts', 'sessions', 'resets', 'policy' => null,
            'active' => (clone $base)->activeGrant()->orderBy('expires_at')->paginate(15),
            'history' => (clone $base)->where('status', '!=', 'pending')
                ->where(fn ($q) => $q->where('status', '!=', 'approved')->orWhereNotNull('revoked_at')->orWhere('expires_at', '<=', now()))
                ->orderByDesc('id')->paginate(15),
            default => (clone $base)->where('status', 'pending')->orderBy('id')->paginate(15),
        };

        $demo = app(\App\Services\NovaDemoRules::class);
        $resetRequests = collect();
        $resettable = collect();
        if ($this->tab === 'resets') {
            $resetRequests = NovaPasswordResetRequest::query()->with(['staff:id,name,phone', 'staffProfile:id,user_id,staff_code,nova_role,status'])->where('status', 'pending')->orderBy('id')->get();
            $resettable = NovaStaffProfile::query()->with('user:id,name')->whereIn('status', ['active', 'training', 'suspended'])->where('user_id', '!=', auth()->id())->orderBy('staff_code')->get();
        }
        $denyRules = $this->tab === 'deny' ? \App\Models\NovaDenyRule::query()->with(['subjectUser:id,name', 'listing:id,code', 'creator:id,name', 'disabler:id,name'])->orderByRaw('disabled_at is null desc')->orderByDesc('id')->limit(60)->get() : collect();
        $denyStaff = $this->tab === 'deny' ? NovaStaffProfile::query()->with('user:id,name')->where('nova_role', '!=', 'admin')->whereIn('status', ['active', 'training'])->orderBy('staff_code')->get() : collect();
        $resetTarget = $this->resetStaffId ? NovaStaffProfile::query()->with('user:id,name')->where('user_id', $this->resetStaffId)->first() : null;

        return view('livewire.nova.security-center', compact('rows', 'stats', 'alerts', 'sessions', 'resetRequests', 'resettable', 'resetTarget', 'demo', 'denyRules', 'denyStaff'))
            ->layout('components.layouts.nova', ['title' => 'Trung tâm bảo mật']);
    }
}
