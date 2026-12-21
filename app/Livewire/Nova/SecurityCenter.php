<?php

namespace App\Livewire\Nova;

use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
use App\Models\User;
use App\Services\NovaAccessService;
use App\Services\NovaSessionService;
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

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function setTab(string $tab): void
    {
        $this->authorizeAdmin();
        abort_unless(in_array($tab, ['pending', 'active', 'history', 'alerts', 'sessions'], true), 404);
        $this->tab = $tab;
        $this->reset(['note', 'actingOn', 'message', 'error', 'actingSession', 'actingSessionUser']);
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
            $service->revoke(auth()->user(), $this->actingSessionUser, $this->actingSession, session()->getId(), $this->note);
            $this->message = 'Đã thu hồi phiên. Người dùng bị đăng xuất ở lần tải trang tiếp theo và nhận thông báo.';
            $this->reset(['actingSession', 'actingSessionUser', 'note']);
        } catch (AuthorizationException $e) { abort(403, $e->getMessage()); }
        catch (ValidationException $e) { $this->error = collect($e->errors())->flatten()->first(); }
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
        ];
        foreach ($rules as [$event, $since, $min, $severity, $title, $unit]) {
            foreach ($grouped($event, $since, $min) as $row) {
                $alerts->push(['severity' => $severity, 'title' => $title, 'actor_id' => (int) $row->actor_user_id, 'detail' => $row->total . ' ' . $unit, 'last_at' => $row->last_at]);
            }
        }

        $ips = NovaAuditLog::query()->where('event', 'auth.login.succeeded')->where('created_at', '>=', $day)->whereNotNull('actor_user_id')
            ->selectRaw('actor_user_id, count(distinct ip_address) as ips, max(created_at) as last_at')->groupBy('actor_user_id')->havingRaw('count(distinct ip_address) >= 5')->get();
        foreach ($ips as $row) {
            $alerts->push(['severity' => 'medium', 'title' => 'Đăng nhập từ nhiều địa chỉ IP khác nhau', 'actor_id' => (int) $row->actor_user_id, 'detail' => $row->ips . ' địa chỉ IP trong 24 giờ', 'last_at' => $row->last_at]);
        }

        $codes = NovaAuditLog::query()->whereIn('event', ['auth.login.failed', 'auth.login.locked'])->where('created_at', '>=', $hour)
            ->selectRaw("json_unquote(json_extract(new_values, '$.staff_code')) as code, count(*) as total, max(created_at) as last_at")->groupBy('code')->havingRaw('count(*) >= 5')->get();
        foreach ($codes as $row) {
            $alerts->push(['severity' => 'high', 'title' => 'Đăng nhập sai nhiều lần', 'actor_id' => null, 'code' => $row->code, 'detail' => $row->total . ' lần thất bại hoặc bị khóa trong 1 giờ', 'last_at' => $row->last_at]);
        }

        $byIp = NovaAuditLog::query()->whereIn('event', ['auth.login.failed', 'auth.login.locked'])->where('created_at', '>=', $hour)->whereNotNull('ip_address')
            ->selectRaw('ip_address, count(*) as total, count(distinct json_unquote(json_extract(new_values, \'$.staff_code\'))) as codes, max(created_at) as last_at')->groupBy('ip_address')->havingRaw('count(*) >= 10')->get();
        foreach ($byIp as $row) {
            $alerts->push(['severity' => 'high', 'title' => 'Một địa chỉ IP thử đăng nhập sai nhiều lần', 'actor_id' => null, 'code' => 'IP ' . $row->ip_address, 'detail' => $row->total . ' lần thất bại hoặc bị khóa, ' . $row->codes . ' mã khác nhau, trong 1 giờ', 'last_at' => $row->last_at]);
        }

        $names = User::query()->whereIn('id', $alerts->pluck('actor_id')->filter()->unique())->pluck('name', 'id');
        return $alerts->map(fn ($a) => $a + ['actor_name' => $a['actor_id'] ? ($names[$a['actor_id']] ?? 'Nhân sự đã xóa') : null])
            ->sortBy([fn ($a, $b) => ($a['severity'] === 'high' ? 0 : 1) <=> ($b['severity'] === 'high' ? 0 : 1), fn ($a, $b) => strcmp((string) $b['last_at'], (string) $a['last_at'])])->values();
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

        $stats['alerts'] = $alerts->count();
        $sessions = $this->tab === 'sessions' ? app(NovaSessionService::class)->listAll(session()->getId()) : collect();
        $rows = match ($this->tab) {
            'alerts', 'sessions' => null,
            'active' => (clone $base)->activeGrant()->orderBy('expires_at')->paginate(15),
            'history' => (clone $base)->where('status', '!=', 'pending')
                ->where(fn ($q) => $q->where('status', '!=', 'approved')->orWhereNotNull('revoked_at')->orWhere('expires_at', '<=', now()))
                ->orderByDesc('id')->paginate(15),
            default => (clone $base)->where('status', 'pending')->orderBy('id')->paginate(15),
        };

        return view('livewire.nova.security-center', compact('rows', 'stats', 'alerts', 'sessions'))
            ->layout('components.layouts.nova', ['title' => 'Trung tâm bảo mật']);
    }
}
