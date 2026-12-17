<?php

namespace App\Livewire\Nova;

use App\Models\NovaAuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class AuditDesk extends Component
{
    use WithPagination;

    public string $eventFilter = '';
    public string $eventGroup = '';
    public string $actorSearch = '';
    public string $subjectSearch = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public bool $filtersApplied = false;

    public function mount(): void { $this->authorizeAdmin(); }

    public function applyFilters(): void
    {
        $this->authorizeAdmin();
        $this->validate([
            'eventFilter' => ['nullable', 'string', 'max:80'],
            'eventGroup' => ['nullable', 'in:handover,other'],
            'actorSearch' => ['nullable', 'string', 'max:120'],
            'subjectSearch' => ['nullable', 'string', 'max:120'],
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d'],
        ]);
        if ($this->dateFrom !== '' && $this->dateTo !== '' && $this->dateTo < $this->dateFrom) {
            $this->addError('dateTo', 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.');
            return;
        }
        $this->filtersApplied = true;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->authorizeAdmin();
        $this->reset(['eventFilter', 'eventGroup', 'actorSearch', 'subjectSearch', 'dateFrom', 'dateTo', 'filtersApplied']);
        $this->resetPage();
        $this->resetValidation();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin']) && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeAdmin();

        $query = NovaAuditLog::query()->with('actor');
        if ($this->filtersApplied) {
            if ($this->eventFilter !== '') $query->where('event', $this->eventFilter);
            if ($this->eventGroup === 'handover') $query->whereIn('event', ['staff.handover_customer', 'staff.handover_listing', 'staff.handover_task', 'staff.handover_and_status_changed']);
            if ($this->eventGroup === 'other') $query->whereNotIn('event', ['staff.handover_customer', 'staff.handover_listing', 'staff.handover_task', 'staff.handover_and_status_changed']);
            if ($this->dateFrom !== '') $query->whereDate('created_at', '>=', $this->dateFrom);
            if ($this->dateTo !== '') $query->whereDate('created_at', '<=', $this->dateTo);
            if (trim($this->actorSearch) !== '') {
                $name = '%' . trim($this->actorSearch) . '%';
                $query->whereHas('actor', fn (Builder $actor) => $actor->where('name', 'like', $name));
            }
            if (trim($this->subjectSearch) !== '') {
                $subject = trim($this->subjectSearch);
                $query->where(fn (Builder $target) => $target->where('subject_type', 'like', '%' . $subject . '%')
                    ->when(ctype_digit($subject), fn (Builder $numeric) => $numeric->orWhere('subject_id', (int) $subject)));
            }
        }

        $events = NovaAuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event');
        $eventLabels = [
            'staff.handover_customer' => 'Bàn giao khách hàng',
            'staff.handover_listing' => 'Bàn giao nguồn hàng',
            'staff.handover_task' => 'Bàn giao công việc',
            'staff.handover_and_status_changed' => 'Tổng kết bàn giao và trạng thái nhân sự',
        ];
        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
        $total = NovaAuditLog::query()->count();

        return view('livewire.nova.audit-desk', compact('logs', 'events', 'eventLabels', 'total'))
            ->layout('components.layouts.nova', ['title' => 'Nhật ký kiểm toán']);
    }
}
