<?php

namespace App\Livewire\Nova;

use App\Models\NovaNotification;
use App\Models\NovaStaffRelationship;
use App\Models\NovaTask;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationDesk extends Component
{
    use WithPagination;

    public string $filter = 'unread';
    public string $successMessage = '';

    public function mount(): void { $this->authorizeDesk(); }
    public function updatedFilter(): void { $this->resetPage(); }

    public function markRead(int $notificationId): void
    {
        $this->authorizeDesk();
        NovaNotification::query()->where('recipient_user_id', Auth::id())
            ->whereNull('read_at')->whereKey($notificationId)->update(['read_at' => now(), 'updated_at' => now()]);
        $this->successMessage = 'Đã đánh dấu thông báo là đã đọc.';
    }

    public function markAllRead(): void
    {
        $this->authorizeDesk();
        NovaNotification::query()->where('recipient_user_id', Auth::id())
            ->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
        $this->successMessage = 'Đã đánh dấu tất cả thông báo là đã đọc.';
    }

    private function authorizeDesk(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])
            && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeDesk();
        $query = NovaNotification::query()->where('recipient_user_id', Auth::id());
        if ($this->filter === 'unread') $query->whereNull('read_at');
        $notifications = $query->with('task')->orderByDesc('created_at')->paginate(20);
        $taskIds = $notifications->getCollection()->pluck('task_id')->filter()->map(fn ($id) => (int) $id)->all();
        $actor = Auth::user();
        if ($actor->hasNovaRole(['admin'])) {
            $accessibleTaskIds = NovaTask::query()->whereIn('id', $taskIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
        } else {
            $userIds = [(int) $actor->id];
            if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
                $branch = $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert';
                $userIds = array_merge($userIds, NovaStaffRelationship::query()
                    ->where('manager_user_id', $actor->id)->where('branch', $branch)
                    ->where('status', 'active')->whereNull('effective_until')
                    ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
            }
            $customerIds = Customer::query()->whereIn('assigned_user_id', $userIds)->select('id');
            $accessibleTaskIds = NovaTask::query()->whereIn('id', $taskIds)
                ->whereIn('assignee_user_id', $userIds)
                ->where(fn (Builder $scope) => $scope->whereNull('customer_id')->orWhereIn('customer_id', $customerIds))
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        $notifications->getCollection()->each(fn ($notification) => $notification->setAttribute(
            'task_accessible', $notification->task && in_array((int) $notification->task_id, $accessibleTaskIds, true)
        ));
        // Notifications that are not tied to a task (access decisions/requests) carry no task data to hide.
        $notifications->getCollection()->each(fn ($notification) => $notification->setAttribute(
            'content_visible', $notification->task_id === null || $notification->task_accessible
        ));
        $unreadCount = NovaNotification::query()->where('recipient_user_id', Auth::id())->whereNull('read_at')->count();

        return view('livewire.nova.notification-desk', compact('notifications', 'unreadCount'))
            ->layout('components.layouts.nova', ['title' => 'Thông báo']);
    }
}
