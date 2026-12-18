<?php

namespace App\Livewire\Nova;

use App\Models\Customer;
use App\Models\NovaCustomerAppointment;
use App\Models\NovaStaffRelationship;
use App\Models\NovaTask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Services\NovaTaskWorkflowService;
use App\Services\NovaCrmService;
use Livewire\Component;
use Livewire\WithPagination;

class ReminderDesk extends Component
{
    use WithPagination;

    public string $filter = 'due';
    public string $successMessage = '';
    public ?int $reviewAppointmentId = null;
    public string $appointmentFeedback = '';

    public function mount(): void { $this->authorizeDesk(); }
    public function updatedFilter(): void { $this->resetPage(); }

    public function completeTask(int $taskId): void
    {
        $this->authorizeDesk();
        $task = $this->visibleTasks()->whereIn('status', ['open', 'in_progress'])->findOrFail($taskId);
        $assignableIds = $this->scopeUserIds();
        abort_unless(Auth::user()->hasNovaRole(['admin']) || in_array((int) $task->assignee_user_id, $assignableIds, true), 403);

        app(NovaTaskWorkflowService::class)->transition(Auth::user(), $task, 'completed');

        $this->successMessage = 'Đã hoàn thành công việc và cập nhật lịch sử chăm sóc khách.';
    }

    public function beginAppointmentReview(int $appointmentId, NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $appointment = NovaCustomerAppointment::query()->with('customer')->findOrFail($appointmentId);
        abort_unless($service->customerVisible(Auth::user(), $appointment->customer), 403);
        abort_unless($appointment->status === 'scheduled' && $appointment->scheduled_at->isPast(), 409);
        $this->reviewAppointmentId = $appointment->id;
        $this->appointmentFeedback = '';
        $this->resetValidation();
    }

    public function saveAppointmentOutcome(NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $this->validate([
            'reviewAppointmentId' => ['required', 'integer'],
            'appointmentFeedback' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $appointment = NovaCustomerAppointment::query()->with('customer')->findOrFail($this->reviewAppointmentId);
        abort_unless($service->customerVisible(Auth::user(), $appointment->customer), 403);
        $service->updateAppointmentStatus(Auth::user(), $appointment, 'completed', $this->appointmentFeedback);
        $this->reviewAppointmentId = null;
        $this->appointmentFeedback = '';
        $this->successMessage = 'Đã lưu kết quả lịch hẹn vào lịch sử chăm sóc.';
    }

    public function cancelAppointment(int $appointmentId, NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $appointment = NovaCustomerAppointment::query()->with('customer')->findOrFail($appointmentId);
        abort_unless($service->customerVisible(Auth::user(), $appointment->customer), 403);
        $service->updateAppointmentStatus(Auth::user(), $appointment, 'cancelled');
        $this->reviewAppointmentId = null;
        $this->successMessage = 'Đã hủy lịch hẹn.';
    }

    private function scopeUserIds(): array
    {
        $actor = Auth::user();
        if ($actor->hasNovaRole(['admin'])) return [];
        $ids = [(int) $actor->id];
        if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
            $branch = $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert';
            $ids = array_merge($ids, NovaStaffRelationship::query()->where('manager_user_id', $actor->id)
                ->where('branch', $branch)->where('status', 'active')->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }
        return array_values(array_unique($ids));
    }

    private function visibleCustomers(): Builder
    {
        if (Auth::user()->hasNovaRole(['admin'])) return Customer::query();
        return Customer::query()->whereIn('assigned_user_id', $this->scopeUserIds());
    }

    private function visibleTasks(): Builder
    {
        $query = NovaTask::query();
        if (Auth::user()->hasNovaRole(['admin'])) return $query;
        $ids = $this->scopeUserIds();
        $customers = $this->visibleCustomers()->select('id');
        return $query->whereIn('assignee_user_id', $ids)
            ->where(fn (Builder $scope) => $scope->whereNull('customer_id')->orWhereIn('customer_id', $customers));
    }

    private function authorizeDesk(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])
            && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeDesk();
        $now = now();
        $activeTasks = fn () => $this->visibleTasks()->whereIn('status', ['open', 'in_progress']);
        $dueReminders = (clone $activeTasks())->whereNotNull('remind_at')->where('remind_at', '<=', $now)->count();
        $overdueCount = (clone $activeTasks())->whereNotNull('due_at')->where('due_at', '<', $now)->count();
        $nextAppointments = NovaCustomerAppointment::query()->whereIn('customer_id', $this->visibleCustomers()->select('id'))
            ->where('status', 'scheduled')->whereBetween('scheduled_at', [$now, $now->copy()->addDays(7)])->count();
        $appointmentOutcomeCount = NovaCustomerAppointment::query()->whereIn('customer_id', $this->visibleCustomers()->select('id'))
            ->where('status', 'scheduled')->where('scheduled_at', '<', $now)->count();

        $tasks = $this->visibleTasks()->with('assignee')->whereIn('status', ['open', 'in_progress']);
        if ($this->filter === 'due') {
            $tasks->whereNotNull('remind_at')->where('remind_at', '<=', $now);
        } elseif ($this->filter === 'overdue') {
            $tasks->whereNotNull('due_at')->where('due_at', '<', $now);
        } elseif ($this->filter === 'upcoming') {
            $end = $now->copy()->addDays(7);
            $tasks->where(fn (Builder $query) => $query
                ->whereBetween('remind_at', [$now, $end])->orWhereBetween('due_at', [$now, $end]));
        }
        $tasks = $tasks->orderByRaw('COALESCE(remind_at, due_at) ASC')->paginate(12);

        $appointments = NovaCustomerAppointment::query()->with('creator')
            ->whereIn('customer_id', $this->visibleCustomers()->select('id'))
            ->where('status', 'scheduled')->whereBetween('scheduled_at', [$now, $now->copy()->addDays(7)])
            ->orderBy('scheduled_at')->limit(12)->get();
        $appointmentsNeedingOutcome = NovaCustomerAppointment::query()->with('creator')
            ->whereIn('customer_id', $this->visibleCustomers()->select('id'))
            ->where('status', 'scheduled')->where('scheduled_at', '<', $now)
            ->orderBy('scheduled_at')->limit(12)->get();
        $manageableAssigneeIds = $this->scopeUserIds();

        return view('livewire.nova.reminder-desk', compact('tasks', 'appointments', 'appointmentsNeedingOutcome', 'appointmentOutcomeCount', 'dueReminders', 'overdueCount', 'nextAppointments', 'manageableAssigneeIds'))
            ->layout('components.layouts.nova', ['title' => 'Nhắc việc & lịch hẹn']);
    }
}
