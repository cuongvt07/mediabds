<?php

namespace App\Livewire\Nova;

use App\Models\RealEstateListing;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryDesk extends Component
{
    use WithPagination;

    public string $search = '';
    public string $propertyType = '';
    public string $transactionType = '';
    public string $province = '';
    public string $minPrice = '';
    public string $maxPrice = '';
    public string $availability = 'active';
    public ?int $selectedListingId = null;

    public function mount(): void
    {
        $this->authorizeInventory();
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedPropertyType(): void { $this->resetPage(); }
    public function updatedTransactionType(): void { $this->resetPage(); }
    public function updatedProvince(): void { $this->resetPage(); }
    public function updatedMinPrice(): void { $this->resetPage(); }
    public function updatedMaxPrice(): void { $this->resetPage(); }
    public function updatedAvailability(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->authorizeInventory();
        $this->reset(['search', 'propertyType', 'transactionType', 'province', 'minPrice', 'maxPrice']);
        $this->availability = 'active';
        $this->resetPage();
    }

    public function showListing(int $listingId): void
    {
        $this->authorizeInventory();
        $this->selectedListingId = $this->inventoryQuery()->whereKey($listingId)->value('id');
        abort_if(! $this->selectedListingId, 404);
    }

    public function closeListing(): void
    {
        $this->authorizeInventory();
        $this->selectedListingId = null;
    }

    public function render()
    {
        $this->authorizeInventory();

        $query = $this->filteredInventoryQuery();
        $listings = $query->orderByDesc('real_estate_listings.id')->paginate(12);
        $listings->getCollection()->each(function (RealEstateListing $listing): void {
            $valuation = $listing->novaValuations->first();
            $listing->setAttribute('nova_approved_price', $valuation ? (float) $valuation->amount : null);
            $listing->setAttribute('nova_preview_image', $this->imageUrl($listing->images[0] ?? null));
        });

        $selectedListing = $this->selectedListingId
            ? $this->inventoryQuery()->whereKey($this->selectedListingId)->firstOrFail()
            : null;
        $selectedImages = $selectedListing
            ? collect($selectedListing->images ?? [])->map(fn ($path) => $this->imageUrl($path))->filter()->values()
            : collect();
        $selectedListing?->setAttribute('nova_approved_price', $selectedListing->novaValuations->first() ? (float) $selectedListing->novaValuations->first()->amount : null);

        $provinces = $this->inventoryQuery()->whereNotNull('province_name')->distinct()->orderBy('province_name')->pluck('province_name');

        return view('livewire.nova.inventory-desk', compact('listings', 'provinces', 'selectedListing', 'selectedImages'))
            ->layout('components.layouts.nova', ['title' => 'Kho bất động sản']);
    }

    private function inventoryQuery()
    {
        return RealEstateListing::query()
            ->novaInventory()
            ->with(['novaWorkflow:id,listing_id,construction_area,usable_area,land_type'])
            ->with(['novaValuations' => fn ($query) => $query
                ->where('valuation_type', 'approved_final')
                ->where('status', 'approved')
                ->reorder()
                ->orderByDesc('reviewed_at')
                ->orderByDesc('id')]);
    }

    private function filteredInventoryQuery()
    {
        $query = $this->inventoryQuery();

        if ($this->availability === 'active') $query->where('is_sold', false);
        elseif ($this->availability === 'sold') $query->where('is_sold', true);

        if ($this->propertyType !== '') $query->where('property_type', $this->propertyType);
        if ($this->transactionType === 'sale') $query->whereIn('type', ['sale', 'Cần bán', 'Bán']);
        elseif ($this->transactionType === 'rent') $query->whereIn('type', ['rent', 'Cho thuê']);
        if ($this->province !== '') $query->where('province_name', $this->province);

        $term = trim($this->search);
        if ($term !== '') {
            $query->where(fn ($where) => $where
                ->where('title', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhere('province_name', 'like', "%{$term}%")
                ->orWhere('district_name', 'like', "%{$term}%")
                ->orWhere('ward_name', 'like', "%{$term}%"));
        }

        $priceSql = '(select nv.amount from nova_valuations nv where nv.listing_id = real_estate_listings.id and nv.valuation_type = ? and nv.status = ? order by nv.reviewed_at desc, nv.id desc limit 1)';
        if ($this->minPrice !== '' && is_numeric($this->minPrice)) {
            $query->whereRaw($priceSql . ' >= ?', ['approved_final', 'approved', (float) $this->minPrice]);
        }
        if ($this->maxPrice !== '' && is_numeric($this->maxPrice)) {
            $query->whereRaw($priceSql . ' <= ?', ['approved_final', 'approved', (float) $this->maxPrice]);
        }

        return $query;
    }

    private function imageUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') return null;
        $path = trim($path);

        if (preg_match('/^https?:\/\//i', $path)) return $path;
        if (str_starts_with($path, '/storage/')) return $path;
        if (Storage::disk('public')->exists($path)) return Storage::disk('public')->url($path);

        return null;
    }

    private function authorizeInventory(): void
    {
        abort_unless(auth()->user()?->hasNovaRole([
            'admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant',
        ]) && auth()->user()->hasVerifiedNovaSession(), 403);
    }
}
