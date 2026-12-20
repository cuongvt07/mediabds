<?php

namespace App\Livewire\Nova;

use App\Models\Customer;
use App\Models\NovaListingWorkflow;
use App\Models\NovaStaffProfile;
use App\Models\NovaStaffRelationship;
use App\Models\NovaTask;
use App\Models\RealEstateListing;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Team structure. Admin sees every team lead's tree, a team lead sees their own tree with
 * work counters, anyone else sees only the people in their own team (no counters).
 * Counters are operational (sources, customers, tasks); no revenue or commission is shown.
 */
class TeamDesk extends Component
{
    public string $tab = 'chart';

    public function mount(): void { $this->authorizeStaff(); }

    public function setTab(string $tab): void
    {
        $this->authorizeStaff();
        abort_unless(in_array($tab, ['chart', 'members'], true), 404);
        $this->tab = $tab;
    }

    private function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->hasActiveNovaProfile() && auth()->user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeStaff();
        $actor = auth()->user();
        $isAdmin = $actor->hasNovaRole(['admin']);
        $isLead = $actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert']);
        $showMetrics = $isAdmin || $isLead;

        if ($isAdmin) {
            $leaderIds = NovaStaffProfile::query()->whereIn('nova_role', ['team_lead_ctv', 'team_lead_expert'])
                ->where('status', 'active')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        } elseif ($isLead) {
            $leaderIds = [(int) $actor->id];
        } else {
            $manager = NovaStaffRelationship::query()->where('staff_user_id', $actor->id)->where('status', 'active')
                ->whereNull('effective_until')->latest('id')->value('manager_user_id');
            $leaderIds = $manager ? [(int) $manager] : [];
        }

        $leaders = NovaStaffProfile::query()->with('user:id,name')->whereIn('user_id', $leaderIds)->orderBy('staff_code')->get();
        $relations = NovaStaffRelationship::query()->with(['staff:id,name', 'staffProfile:id,user_id,nova_role,staff_code,status'])
            ->whereIn('manager_user_id', $leaderIds ?: [0])->where('status', 'active')->whereNull('effective_until')->get()
            ->groupBy('manager_user_id');

        $memberIds = $relations->flatten(1)->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all();
        $metricIds = array_values(array_unique(array_merge($memberIds, $leaderIds)));
        $metrics = $showMetrics ? $this->metrics($metricIds) : [];

        $teams = $leaders->map(function (NovaStaffProfile $leader) use ($relations, $metrics) {
            $members = ($relations->get($leader->user_id) ?? collect())->map(fn ($relation) => [
                'id' => (int) $relation->staff_user_id, 'name' => $relation->staff?->name ?? 'Nhân sự',
                'role' => $relation->staffProfile?->nova_role, 'code' => $relation->staffProfile?->staff_code,
                'metrics' => $metrics[(int) $relation->staff_user_id] ?? null,
            ])->sortByDesc(fn ($member) => $member['metrics']['admitted'] ?? 0)->values();
            return ['leader' => $leader, 'leaderMetrics' => $metrics[(int) $leader->user_id] ?? null, 'members' => $members];
        });

        $totals = $showMetrics ? [
            'members' => $teams->sum(fn ($team) => $team['members']->count()),
            'submitted' => $teams->sum(fn ($team) => $team['members']->sum(fn ($m) => $m['metrics']['submitted'] ?? 0)),
            'admitted' => $teams->sum(fn ($team) => $team['members']->sum(fn ($m) => $m['metrics']['admitted'] ?? 0)),
            'overdue' => $teams->sum(fn ($team) => $team['members']->sum(fn ($m) => $m['metrics']['overdue'] ?? 0)),
        ] : null;
        $ranking = $showMetrics
            ? $teams->flatMap(fn ($team) => $team['members'])->sortByDesc(fn ($m) => $m['metrics']['admitted'] ?? 0)->take(8)->values()
            : collect();
        $rankMax = max(1, (int) $ranking->max(fn ($m) => $m['metrics']['admitted'] ?? 0));

        return view('livewire.nova.team-desk', [
            'teams' => $teams, 'showMetrics' => $showMetrics, 'isAdmin' => $isAdmin, 'totals' => $totals,
            'ranking' => $ranking, 'rankMax' => $rankMax, 'roleLabels' => ProfileDesk::ROLE_LABELS,
        ])->layout('components.layouts.nova', ['title' => 'Đội nhóm']);
    }

    /** @return array<int, array{submitted:int, admitted:int, customers:int, openTasks:int, overdue:int}> */
    private function metrics(array $userIds): array
    {
        if ($userIds === []) return [];
        $submitted = NovaListingWorkflow::query()->whereIn('source_user_id', $userIds)->selectRaw('source_user_id as uid, count(*) c')->groupBy('source_user_id')->pluck('c', 'uid');
        $admitted = RealEstateListing::query()->novaInventory()->join('nova_listing_workflows as w', 'w.listing_id', '=', 'real_estate_listings.id')
            ->whereIn('w.source_user_id', $userIds)->selectRaw('w.source_user_id as uid, count(*) c')->groupBy('w.source_user_id')->pluck('c', 'uid');
        $customers = Customer::query()->whereIn('assigned_user_id', $userIds)->selectRaw('assigned_user_id as uid, count(*) c')->groupBy('assigned_user_id')->pluck('c', 'uid');
        $open = NovaTask::query()->whereIn('assignee_user_id', $userIds)->whereIn('status', ['open', 'in_progress'])->selectRaw('assignee_user_id as uid, count(*) c')->groupBy('assignee_user_id')->pluck('c', 'uid');
        $overdue = NovaTask::query()->whereIn('assignee_user_id', $userIds)->whereIn('status', ['open', 'in_progress'])->where('due_at', '<', now())->selectRaw('assignee_user_id as uid, count(*) c')->groupBy('assignee_user_id')->pluck('c', 'uid');
        $result = [];
        foreach ($userIds as $id) {
            $result[$id] = ['submitted' => (int) ($submitted[$id] ?? 0), 'admitted' => (int) ($admitted[$id] ?? 0), 'customers' => (int) ($customers[$id] ?? 0),
                'openTasks' => (int) ($open[$id] ?? 0), 'overdue' => (int) ($overdue[$id] ?? 0)];
        }
        return $result;
    }
}
