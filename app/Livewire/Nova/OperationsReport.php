<?php

namespace App\Livewire\Nova;

use App\Models\Customer;
use App\Models\NovaCustomerListingMatch;
use App\Models\NovaCustomerNeed;
use App\Models\NovaListingWorkflow;
use App\Models\NovaMarketingDraft;
use App\Models\NovaStaffRelationship;
use App\Models\NovaTask;
use App\Models\NovaValuation;
use App\Models\RealEstateListing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class OperationsReport extends Component
{
    private function userIdsInScope(): array
    {
        $actor = Auth::user();
        if ($actor->hasNovaRole(['admin'])) {
            return \App\Models\NovaStaffProfile::query()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        }

        $ids = [(int) $actor->id];
        if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
            $branch = $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert';
            $ids = array_merge($ids, NovaStaffRelationship::query()
                ->where('manager_user_id', $actor->id)->where('branch', $branch)
                ->where('status', 'active')->whereNull('effective_until')
                ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all());
        }

        return array_values(array_unique($ids));
    }

    private function visibleWorkflows(): Builder
    {
        $query = NovaListingWorkflow::query();
        if (Auth::user()->hasNovaRole(['admin'])) return $query;
        $ids = $this->userIdsInScope();
        return $query->where(fn (Builder $scope) => $scope
            ->whereIn('source_user_id', $ids)->orWhereIn('entered_by_user_id', $ids)->orWhereIn('owner_user_id', $ids));
    }

    private function visibleCustomers(): Builder
    {
        if (Auth::user()->hasNovaRole(['admin'])) return Customer::query();
        return Customer::query()->whereIn('assigned_user_id', $this->userIdsInScope());
    }

    private function visibleNeeds(): Builder
    {
        return NovaCustomerNeed::query()->whereIn('customer_id', $this->visibleCustomers()->select('id'));
    }

    private function visibleTasks(): Builder
    {
        $query = NovaTask::query();
        if (Auth::user()->hasNovaRole(['admin'])) return $query;
        $userIds = $this->userIdsInScope();
        $customerIds = $this->visibleCustomers()->select('id');
        return $query->whereIn('assignee_user_id', $userIds)
            ->where(fn (Builder $scope) => $scope
                ->whereNull('customer_id')->orWhereIn('customer_id', $customerIds));
    }

    private function authorizeReport(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])
            && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    public function mount(): void { $this->authorizeReport(); }

    public function render()
    {
        $this->authorizeReport();
        $actor = Auth::user();
        $canSeeIntake = $actor->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']);
        $canSeeValuation = $actor->hasNovaRole(['admin', 'team_lead_expert', 'expert']);

        $inventory = RealEstateListing::query()->novaInventory()->where('is_sold', false);
        $inventoryTotal = (clone $inventory)->count();
        $inventoryByType = (clone $inventory)->selectRaw("COALESCE(NULLIF(property_type, ''), 'Chưa phân loại') as label, COUNT(*) as total")
            ->groupBy('property_type')->orderByDesc('total')->limit(8)->get();

        $workflowCounts = collect();
        $newIntake30Days = 0;
        $valuationQueueCount = 0;
        if ($canSeeIntake) {
            $workflowCounts = $this->visibleWorkflows()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            $newIntake30Days = $this->visibleWorkflows()->where('submitted_at', '>=', now()->subDays(30))->count();
        }
        if ($canSeeValuation) {
            $valuationQueueCount = $this->visibleWorkflows()->where('status', 'pending_approval')->whereNotNull('verified_at')->count();
        }

        $lifecycleCounts = $this->visibleNeeds()->selectRaw('lifecycle_status, COUNT(*) as total')->groupBy('lifecycle_status')->pluck('total', 'lifecycle_status');
        $needCount = $this->visibleNeeds()->count();
        $matchCounts = NovaCustomerListingMatch::query()->whereIn('customer_need_id', $this->visibleNeeds()->select('id'))
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $tasks = $this->visibleTasks();
        $taskCounts = (clone $tasks)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $overdueTasks = $this->visibleTasks()->whereIn('status', ['open', 'in_progress'])->whereNotNull('due_at')->where('due_at', '<', now())->count();
        $upcomingAppointments = \App\Models\NovaCustomerAppointment::query()
            ->whereIn('customer_id', $this->visibleCustomers()->select('id'))
            ->where('status', 'scheduled')->whereBetween('scheduled_at', [now(), now()->addDays(7)])->count();
        $appointmentOutcomeCount = \App\Models\NovaCustomerAppointment::query()
            ->whereIn('customer_id', $this->visibleCustomers()->select('id'))
            ->where('status', 'scheduled')->where('scheduled_at', '<', now())->count();

        $draftCounts = NovaMarketingDraft::query()->where('created_by_user_id', $actor->id)
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('livewire.nova.operations-report', compact(
            'canSeeIntake', 'canSeeValuation', 'inventoryTotal', 'inventoryByType', 'workflowCounts', 'newIntake30Days',
            'valuationQueueCount', 'lifecycleCounts', 'needCount', 'matchCounts', 'taskCounts', 'overdueTasks',
            'upcomingAppointments', 'appointmentOutcomeCount', 'draftCounts'
        ))->layout('components.layouts.nova', ['title' => 'Báo cáo điều hành']);
    }
}
