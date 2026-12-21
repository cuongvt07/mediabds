<?php

namespace App\Livewire\Nova;

use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
use App\Models\User;
use App\Services\NovaAccessService;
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

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function setTab(string $tab): void
    {
        $this->authorizeAdmin();
        abort_unless(in_array($tab, ['pending', 'active', 'history', 'alerts'], true), 404);
        $this->tab = $tab;
        $this->reset(['note', 'actingOn', 'message', 'error']);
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
        $rows = match ($this->tab) {
            'alerts' => null,
            'active' => (clone $base)->activeGrant()->orderBy('expires_at')->paginate(15),
            'history' => (clone $base)->where('status', '!=', 'pending')
                ->where(fn ($q) => $q->where('status', '!=', 'approved')->orWhereNotNull('revoked_at')->orWhere('expires_at', '<=', now()))
                ->orderByDesc('id')->paginate(15),
            default => (clone $base)->where('status', 'pending')->orderBy('id')->paginate(15),
        };

        return view('livewire.nova.security-center', compact('rows', 'stats', 'alerts'))
            ->layout('components.layouts.nova', ['title' => 'Trung tâm bảo mật']);
    }
}
