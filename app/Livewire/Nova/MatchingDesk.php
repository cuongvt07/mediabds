<?php

namespace App\Livewire\Nova;

use App\Models\NovaCustomerListingMatch;
use App\Models\NovaCustomerNeed;
use App\Models\NovaAuditLog;
use App\Models\NovaStaffRelationship;
use App\Services\NovaCrmService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class MatchingDesk extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'active';
    public string $typeFilter = '';
    public ?int $selectedNeedId = null;
    public string $successMessage = '';

    public function mount(): void
    {
        $this->authorizeDesk();
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    public function generateMatches(int $needId, NovaCrmService $service): void
    {
        $need = $this->visibleNeeds()->with('customer')->findOrFail($needId);
        $count = $service->generateMatches(Auth::user(), $need);
        $this->selectedNeedId = $needId;
        $this->successMessage = $count
            ? "Đã cập nhật {$count} đề xuất từ kho NOVA. Cần xác nhận trước khi giới thiệu với khách."
            : 'Chưa có sản phẩm trong kho đạt tiêu chí nhu cầu này.';
    }

    public function reviewMatch(int $matchId, string $decision, NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $match = NovaCustomerListingMatch::query()->with(['customer', 'need'])->findOrFail($matchId);
        abort_unless($this->visibleNeeds()->whereKey($match->customer_need_id)->exists(), 403);
        $service->reviewMatch(Auth::user(), $match, $decision);
        $this->successMessage = $decision === 'confirmed'
            ? 'Đã xác nhận đề xuất phù hợp. Có thể tiếp tục tư vấn khách.'
            : 'Đã loại đề xuất khỏi danh sách phù hợp.';
    }

    public function markIntroduced(int $matchId, NovaCrmService $service): void
    {
        $this->authorizeDesk();
        $match = NovaCustomerListingMatch::query()->findOrFail($matchId);
        abort_unless($this->visibleNeeds()->whereKey($match->customer_need_id)->exists(), 403);
        $service->markMatchIntroduced(Auth::user(), $match);
        $this->successMessage = 'Đã ghi nhận nhân viên giới thiệu sản phẩm này với khách. NOVA không tự gửi tin nhắn.';
    }

    public function showMatches(int $needId): void
    {
        $this->authorizeDesk();
        $need = $this->visibleNeeds()->findOrFail($needId);
        NovaAuditLog::query()->create([
            'actor_user_id' => Auth::id(), 'event' => 'crm.customer_matches_viewed',
            'subject_type' => NovaCustomerNeed::class, 'subject_id' => $need->id,
            'reason' => 'authorized_matching_detail_view', 'new_values' => ['customer_id' => $need->customer_id],
            'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(),
        ]);
        $this->selectedNeedId = $needId;
    }

    private function visibleNeeds(): Builder
    {
        $actor = Auth::user();
        return NovaCustomerNeed::query()
            ->where('is_active', true)
            ->whereHas('customer', function (Builder $customers) use ($actor): void {
                if ($actor->hasNovaRole(['admin'])) return;
                $userIds = [(int) $actor->id];
                if ($actor->hasNovaRole(['team_lead_ctv', 'team_lead_expert'])) {
                    $branch = $actor->hasNovaRole(['team_lead_ctv']) ? 'ctv' : 'expert';
                    $reports = NovaStaffRelationship::query()
                        ->where('manager_user_id', $actor->id)
                        ->where('branch', $branch)
                        ->where('status', 'active')
                        ->whereNull('effective_until')
                        ->pluck('staff_user_id')->map(fn ($id) => (int) $id)->all();
                    $userIds = array_merge($userIds, $reports);
                }
                $customers->whereIn('assigned_user_id', $userIds);
            });
    }

    private function authorizeDesk(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])
            && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    public function render()
    {
        $this->authorizeDesk();

        $needs = $this->visibleNeeds()->with('customer')
            ->withCount(['matches as suggested_count' => fn (Builder $query) => $query->where('status', 'suggested')])
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%' . trim($this->search) . '%';
                $query->whereHas('customer', fn (Builder $customer) => $customer
                    ->where('name', 'like', $term)->orWhere('code', 'like', $term));
            })
            ->when($this->typeFilter !== '', fn (Builder $query) => $query->where('property_type', $this->typeFilter))
            ->when($this->status === 'needs_match', fn (Builder $query) => $query->whereDoesntHave('matches', fn (Builder $matches) => $matches->where('status', 'suggested')))
            ->latest()->paginate(10);

        $propertyTypes = $this->visibleNeeds()->whereNotNull('property_type')->where('property_type', '!=', '')->distinct()->orderBy('property_type')->pluck('property_type');
        $matches = collect();
        $selectedNeed = null;
        if ($this->selectedNeedId) {
            $selectedNeed = $this->visibleNeeds()->with('customer')->findOrFail($this->selectedNeedId);
            $matches = $selectedNeed->matches()->with(['listing.novaValuations' => fn ($valuation) => $valuation
                    ->where('valuation_type', 'approved_final')->where('status', 'approved')->latest('reviewed_at')])
                ->whereHas('listing', fn (Builder $listing) => $listing->novaInventory()->where('is_sold', false))
                ->orderByRaw("CASE status WHEN 'suggested' THEN 0 WHEN 'confirmed' THEN 1 ELSE 2 END")
                ->orderByDesc('score')->get();
        }

        return view('livewire.nova.matching-desk', compact('needs', 'matches', 'selectedNeed', 'propertyTypes'))
            ->layout('components.layouts.nova', ['title' => 'Ghép khách với kho NOVA']);
    }
}
