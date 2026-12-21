<?php

namespace App\Livewire\Nova;

use App\Models\NovaCustomerNeed;
use App\Models\NovaAuditLog;
use App\Models\NovaStaffRelationship;
use App\Models\NovaNotification;
use App\Models\NovaTask;
use App\Models\User;
use App\Services\NovaTaskWorkflowService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class TaskDesk extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public ?int $editingTaskId = null;
    public ?int $focusTaskId = null;
    public string $title = '';
    public string $description = '';
    public string $dueAt = '';
    public string $remindAt = '';
    public ?int $customerId = null;
    public ?int $needId = null;
    public ?int $assigneeId = null;
    public string $filter = 'active';
    public string $successMessage = '';

    public function mount(): void
    {
        $this->authorizeDesk();
        $this->assigneeId = (int) auth()->id();
        $requestedTask = request()->query('task');
        if ($requestedTask !== null) {
            abort_unless(is_scalar($requestedTask) && ctype_digit((string) $requestedTask), 404);
            $this->focusTaskId = (int) $requestedTask;
            abort_unless($this->scopedTasks()->whereKey($this->focusTaskId)->exists(), 404);
        }
        // Arrive from a customer profile ("Nhắc chăm sóc"): open the form with that customer and need already chosen.
        $customer = request()->query('customer');
        if (is_scalar($customer) && ctype_digit((string) $customer) && $this->visibleCustomers()->whereKey((int) $customer)->exists()) {
            $this->customerId = (int) $customer;
            $need = request()->query('need');
            if (is_scalar($need) && ctype_digit((string) $need) && NovaCustomerNeed::query()->whereKey((int) $need)->where('customer_id', $this->customerId)->exists()) $this->needId = (int) $need;
            $this->title = 'Chăm sóc khách ' . \App\Models\Customer::query()->whereKey($this->customerId)->value('name');
            $this->showForm = true;
        }
    }

    public function setFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['active', 'completed', 'all'], true), 422);
        $this->filter = $filter;
        $this->resetPage();
    }

    public function clearFocus(): void { $this->focusTaskId = null; }

    public function render()
    {
        $this->authorizeDesk();
        $query = $this->scopedTasks()->with(['customer', 'need', 'assignee']);
        if ($this->focusTaskId) $query->whereKey($this->focusTaskId);
        if ($this->filter === 'active') $query->whereIn('status', ['open', 'in_progress']);
        elseif ($this->filter === 'completed') $query->where('status', 'completed');
        $tasks = $query->orderByRaw('due_at is null')->orderBy('due_at')->paginate(15);
        $customers = $this->visibleCustomers()->orderBy('name')->get(['id', 'name', 'phone']);
        $needs = $this->customerId ? NovaCustomerNeed::query()->where('customer_id', $this->customerId)->where('is_active', true)->orderByDesc('id')->get(['id', 'property_type', 'transaction_type']) : collect();
        $assignees = $this->assignableUsers();
        $taskCounts = ['all' => $this->scopedTasks()->count(), 'completed' => $this->scopedTasks()->where('status', 'completed')->count()];
        $taskCounts['active'] = $this->scopedTasks()->whereIn('status', ['open', 'in_progress'])->count();
        return view('livewire.nova.task-desk', compact('tasks', 'customers', 'needs', 'assignees', 'taskCounts'))
            ->layout('components.layouts.nova', ['title' => 'Công việc & lịch nhắc']);
    }

    public function updatedCustomerId(): void { $this->needId = null; }

    public function editTask(int $taskId): void
    {
        $this->authorizeDesk();
        $task = $this->scopedTasks()->findOrFail($taskId);
        abort_unless($this->assignableUsers()->contains('id', (int) $task->assignee_user_id), 403);

        $this->editingTaskId = $task->id;
        $this->title = $task->title;
        $this->description = $task->description ?? '';
        $this->customerId = $task->customer_id;
        $this->needId = $task->customer_need_id;
        $this->assigneeId = (int) $task->assignee_user_id;
        $this->dueAt = $task->due_at?->format('Y-m-d\\TH:i') ?? '';
        $this->remindAt = $task->remind_at?->format('Y-m-d\\TH:i') ?? '';
        $this->showForm = true;
        $this->successMessage = '';
    }

    public function cancelForm(): void
    {
        $this->reset(['showForm', 'editingTaskId', 'title', 'description', 'dueAt', 'remindAt', 'customerId', 'needId']);
        $this->assigneeId = (int) auth()->id();
        $this->resetValidation();
    }

    public function startNewTask(): void
    {
        $this->cancelForm();
        $this->showForm = true;
        $this->successMessage = '';
    }

    public function saveTask(): void
    {
        $this->authorizeDesk();
        $data = $this->validate([
            'title' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string', 'max:4000'],
            'customerId' => ['nullable', 'integer'], 'needId' => ['nullable', 'integer'],
            'assigneeId' => ['required', 'integer'], 'dueAt' => ['nullable', 'date'], 'remindAt' => ['nullable', 'date'],
        ]);
        if ($this->customerId && ! $this->visibleCustomers()->whereKey($this->customerId)->exists()) abort(403);
        if (! $this->assignableUsers()->contains('id', (int) $this->assigneeId)) abort(403);
        if ($this->needId) {
            $need = NovaCustomerNeed::query()->with('customer')->findOrFail($this->needId);
            abort_unless((int) $need->customer_id === (int) $this->customerId && $this->visibleCustomers()->whereKey($need->customer_id)->exists(), 403);
        }
        if ($this->dueAt && $this->remindAt && strtotime($this->remindAt) > strtotime($this->dueAt)) {
            $this->addError('remindAt', 'Thời điểm nhắc phải trước hoặc bằng hạn xử lý.');
            return;
        }
        DB::transaction(function () {
            if ($this->editingTaskId) {
                $task = $this->scopedTasks()->lockForUpdate()->findOrFail($this->editingTaskId);
                abort_unless($this->assignableUsers()->contains('id', (int) $task->assignee_user_id), 403);
                $before = [
                    'title' => $task->title, 'description' => $task->description,
                    'customer_id' => $task->customer_id, 'customer_need_id' => $task->customer_need_id,
                    'assignee_user_id' => $task->assignee_user_id,
                    'due_at' => $task->due_at?->toIso8601String(), 'remind_at' => $task->remind_at?->toIso8601String(),
                ];
                $assigneeChanged = (int) $task->assignee_user_id !== (int) $this->assigneeId;
                $remindAt = $this->remindAt ? \Illuminate\Support\Carbon::parse($this->remindAt) : null;
                $reminderChanged = $task->remind_at?->toIso8601String() !== $remindAt?->toIso8601String();
                $titleChanged = $task->title !== trim($this->title);
                $task->forceFill([
                    'title' => trim($this->title), 'description' => trim($this->description) ?: null,
                    'customer_id' => $this->customerId, 'customer_need_id' => $this->needId,
                    'assignee_user_id' => $this->assigneeId,
                    'due_at' => $this->dueAt ?: null, 'remind_at' => $this->remindAt ?: null,
                ])->save();
                $notificationSync = 'unchanged';
                $notificationCount = 0;
                $unreadNotifications = NovaNotification::query()->where('task_id', $task->id)->whereNull('read_at');
                if ($reminderChanged) {
                    $notificationCount = $unreadNotifications->update(['read_at' => now(), 'updated_at' => now()]);
                    $notificationSync = 'closed_old_reminder';
                } elseif ($assigneeChanged) {
                    $notificationCount = $unreadNotifications->update([
                        'recipient_user_id' => $task->assignee_user_id,
                        'title' => $task->title,
                        'updated_at' => now(),
                    ]);
                    $notificationSync = 'reassigned';
                } elseif ($titleChanged) {
                    $notificationCount = $unreadNotifications->update(['title' => $task->title, 'updated_at' => now()]);
                    $notificationSync = 'title_refreshed';
                }
                $after = [
                    'title' => $task->title, 'description' => $task->description,
                    'customer_id' => $task->customer_id, 'customer_need_id' => $task->customer_need_id,
                    'assignee_user_id' => $task->assignee_user_id,
                    'due_at' => $task->due_at?->toIso8601String(), 'remind_at' => $task->remind_at?->toIso8601String(),
                    'reminder_notifications' => ['action' => $notificationSync, 'updated_count' => $notificationCount],
                ];
                NovaAuditLog::query()->create([
                    'actor_user_id' => auth()->id(), 'event' => 'task.updated',
                    'subject_type' => NovaTask::class, 'subject_id' => $task->id,
                    'old_values' => $before, 'new_values' => $after,
                ]);
                return;
            }

            $task = NovaTask::query()->create([
                'title' => trim($this->title), 'description' => trim($this->description) ?: null,
                'customer_id' => $this->customerId, 'customer_need_id' => $this->needId,
                'assignee_user_id' => $this->assigneeId, 'created_by_user_id' => auth()->id(),
                'due_at' => $this->dueAt ?: null, 'remind_at' => $this->remindAt ?: null,
            ]);
            NovaAuditLog::query()->create(['actor_user_id' => auth()->id(), 'event' => 'task.created', 'subject_type' => NovaTask::class, 'subject_id' => $task->id, 'new_values' => ['title' => $task->title, 'customer_id' => $task->customer_id, 'assignee_user_id' => $task->assignee_user_id, 'due_at' => $task->due_at?->toIso8601String(), 'remind_at' => $task->remind_at?->toIso8601String()]]);
            return $task;
        });
        $wasEditing = $this->editingTaskId !== null;
        $this->cancelForm();
        $this->successMessage = $wasEditing ? 'Đã cập nhật công việc và lưu lịch sử thay đổi.' : 'Đã tạo công việc và lưu lịch sử.';
    }

    public function setStatus(int $taskId, string $status): void
    {
        $this->authorizeDesk();
        if (! in_array($status, ['in_progress', 'completed', 'open'], true)) abort(422);
        $task = $this->scopedTasks()->findOrFail($taskId);
        $manageableAssignees = $this->assignableUsers()->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (! in_array((int) $task->assignee_user_id, $manageableAssignees, true)) abort(403);
        app(NovaTaskWorkflowService::class)->transition(auth()->user(), $task, $status);
        $this->successMessage = $status === 'completed' ? 'Đã hoàn thành công việc và cập nhật lịch sử chăm sóc khách.' : 'Đã cập nhật trạng thái công việc.';
    }

    private function scopedTasks()
    {
        $query = NovaTask::query();
        if (auth()->user()->hasNovaRole(['admin'])) return $query;
        $ids = [(int) auth()->id()];
        $role = auth()->user()->novaStaffProfile?->nova_role;
        $branch = in_array($role, ['team_lead_ctv', 'ctv'], true) ? 'ctv' : 'expert';
        if (in_array($role, ['team_lead_ctv', 'team_lead_expert'], true)) {
            $ids = array_merge($ids, NovaStaffRelationship::query()->where('manager_user_id', auth()->id())->where('branch', $branch)->where('status', 'active')->whereNull('effective_until')->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }
        return $query->whereIn('assignee_user_id', $ids)
            ->where(fn ($scope) => $scope->whereNull('customer_id')->orWhereIn('customer_id', $this->visibleCustomers()->select('id')));
    }

    private function visibleCustomers()
    {
        $actor = auth()->user();
        if ($actor->hasNovaRole(['admin'])) return \App\Models\Customer::query();
        $ids = [(int) $actor->id];
        $role = $actor->novaStaffProfile?->nova_role;
        if (in_array($role, ['team_lead_ctv', 'team_lead_expert'], true)) {
            $branch = $role === 'team_lead_ctv' ? 'ctv' : 'expert';
            $ids = array_merge($ids, NovaStaffRelationship::query()->where('manager_user_id', $actor->id)->where('branch', $branch)->where('status', 'active')->whereNull('effective_until')->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }
        return \App\Models\Customer::query()->whereIn('assigned_user_id', array_unique($ids));
    }

    private function assignableUsers()
    {
        $actor = auth()->user();
        $ids = [(int) $actor->id];
        if ($actor->hasNovaRole(['admin'])) $ids = \App\Models\NovaStaffProfile::query()->where('status', 'active')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        elseif ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
            $branch = $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert';
            $ids = array_merge($ids, NovaStaffRelationship::query()->where('manager_user_id', $actor->id)->where('branch', $branch)->where('status', 'active')->whereNull('effective_until')->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }
        return User::query()->whereIn('id', array_unique($ids))->orderBy('name')->get(['id', 'name']);
    }

    private function authorizeDesk(): void { abort_unless(auth()->user()?->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']) && auth()->user()->hasVerifiedNovaSession(), 403); }
}
