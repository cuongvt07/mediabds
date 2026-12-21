<?php

namespace App\Livewire\Nova;

use App\Models\RealEstateListingSale;
use App\Services\NovaDemoRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class TransactionDesk extends Component
{
    use WithPagination;

    public string $search = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public bool $onlyAllocationMismatches = false;
    public bool $onlyMissingBasicInfo = false;
    public bool $filtersApplied = false;
    public ?int $selectedSaleId = null;

    public function mount(): void { $this->authorizeAdmin(); }
    public function updatedSearch(): void { $this->resetPage(); }

    public function applyFilters(): void
    {
        $this->authorizeAdmin();
        $this->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d'],
            'onlyAllocationMismatches' => ['boolean'],
            'onlyMissingBasicInfo' => ['boolean'],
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
        $this->reset(['search', 'dateFrom', 'dateTo', 'onlyAllocationMismatches', 'onlyMissingBasicInfo', 'filtersApplied', 'selectedSaleId']);
        $this->resetPage();
        $this->resetValidation();
    }

    public function showSale(int $saleId): void
    {
        $this->authorizeAdmin();
        $this->selectedSaleId = $this->baseQuery()->whereKey($saleId)->value('id');
        abort_if(! $this->selectedSaleId, 404);
    }

    public function closeSale(): void
    {
        $this->authorizeAdmin();
        $this->selectedSaleId = null;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin']) && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    private function baseQuery(): Builder
    {
        return RealEstateListingSale::query()->whereHas('listing', fn (Builder $listing) => $listing->novaInventory());
    }

    private function filteredQuery(): Builder
    {
        $query = $this->baseQuery();
        if ($this->filtersApplied && $this->onlyAllocationMismatches) {
            $query->whereRaw($this->allocationMismatchSql());
        }
        if ($this->filtersApplied && $this->onlyMissingBasicInfo) {
            $query->where(fn (Builder $sales) => $sales->whereNull('sold_at')->orWhereNull('sold_by_user_id'));
        }
        if ($this->filtersApplied) {
            $term = trim($this->search);
            if ($term !== '') {
                $query->where(function (Builder $sales) use ($term): void {
                    $sales->where('project_name', 'like', '%' . $term . '%')
                        ->orWhereHas('listing', fn (Builder $listing) => $listing->where('title', 'like', '%' . $term . '%')->orWhere('code', 'like', '%' . $term . '%'));
                });
            }
            if ($this->dateFrom !== '') $query->whereDate('sold_at', '>=', $this->dateFrom);
            if ($this->dateTo !== '') $query->whereDate('sold_at', '<=', $this->dateTo);
        }
        return $query;
    }

    private function allocationMismatchSql(): string
    {
        return 'ABS(COALESCE(real_estate_listing_sales.net_received_amount, 0) - COALESCE((SELECT SUM(m.received_amount) FROM real_estate_listing_sale_members AS m WHERE m.sale_id = real_estate_listing_sales.id), 0)) > 1';
    }

    public function render()
    {
        $this->authorizeAdmin();
        $sales = $this->filteredQuery()->with(['listing', 'soldBy', 'members.user'])->orderByDesc('sold_at')->orderByDesc('id')->paginate(15);
        $summary = (clone $this->filteredQuery())->selectRaw(
            'COUNT(*) as total_sales, COALESCE(SUM(actual_price), 0) as actual_price_total, COALESCE(SUM(net_received_amount), 0) as recorded_net_total, '
            . 'SUM(CASE WHEN ' . $this->allocationMismatchSql() . ' THEN 1 ELSE 0 END) as allocation_mismatch_total, '
            . 'SUM(CASE WHEN sold_at IS NULL OR sold_by_user_id IS NULL THEN 1 ELSE 0 END) as missing_basic_info_total'
        )->first();
        $selectedSale = $this->selectedSaleId
            ? $this->baseQuery()->with(['listing', 'soldBy', 'members.user'])->findOrFail($this->selectedSaleId)
            : null;

        $demo = app(NovaDemoRules::class);
        return view('livewire.nova.transaction-desk', compact('sales', 'summary', 'selectedSale', 'demo'))
            ->layout('components.layouts.nova', ['title' => 'Sổ giao dịch']);
    }
}
