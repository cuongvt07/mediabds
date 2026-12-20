<?php

namespace App\Livewire\Nova;

use App\Models\NovaAccessRequest;
use App\Models\NovaAuditLog;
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
        abort_unless(in_array($tab, ['pending', 'active', 'history'], true), 404);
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

    public function render()
    {
        $this->authorizeAdmin();
        $base = NovaAccessRequest::query()->with(['requester:id,name', 'reviewer:id,name', 'revoker:id,name', 'listing:id,code,title']);

        $stats = [
            'pending' => NovaAccessRequest::query()->where('status', 'pending')->count(),
            'active' => NovaAccessRequest::query()->activeGrant()->count(),
            'expiring' => NovaAccessRequest::query()->activeGrant()->where('expires_at', '<=', now()->addHour())->count(),
            'views24h' => NovaAuditLog::query()->where('event', 'access.contact_viewed')->where('created_at', '>=', now()->subDay())->count(),
            'denied24h' => NovaAuditLog::query()->where('event', 'access.contact_denied')->where('created_at', '>=', now()->subDay())->count(),
        ];

        $rows = match ($this->tab) {
            'active' => (clone $base)->activeGrant()->orderBy('expires_at')->paginate(15),
            'history' => (clone $base)->where('status', '!=', 'pending')
                ->where(fn ($q) => $q->where('status', '!=', 'approved')->orWhereNotNull('revoked_at')->orWhere('expires_at', '<=', now()))
                ->orderByDesc('id')->paginate(15),
            default => (clone $base)->where('status', 'pending')->orderBy('id')->paginate(15),
        };

        return view('livewire.nova.security-center', compact('rows', 'stats'))
            ->layout('components.layouts.nova', ['title' => 'Trung tâm bảo mật']);
    }
}
