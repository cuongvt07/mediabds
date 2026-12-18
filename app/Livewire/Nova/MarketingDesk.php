<?php

namespace App\Livewire\Nova;

use App\Models\NovaAuditLog;
use App\Models\NovaMarketingDraft;
use App\Models\RealEstateListing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class MarketingDesk extends Component
{
    use WithPagination;

    public string $search = '';
    public string $province = '';
    public string $channel = 'facebook';
    public string $draftTitle = '';
    public string $draftBody = '';
    public ?int $editingDraftId = null;
    public bool $showComposer = false;
    public string $publishedUrl = '';
    public string $successMessage = '';

    public function mount(): void { $this->authorizeDesk(); }
    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedProvince(): void { $this->resetPage(); }

    public function toggleListing(int $listingId): void
    {
        $this->authorizeDesk();
        $this->inventoryQuery()->whereKey($listingId)->findOrFail($listingId);
        $userId = Auth::id();
        $item = DB::table('nova_marketing_basket_items')->where('user_id', $userId)->where('listing_id', $listingId)->first();
        if ($item) {
            DB::table('nova_marketing_basket_items')->where('id', $item->id)->delete();
        } else {
            DB::table('nova_marketing_basket_items')->insert(['user_id' => $userId, 'listing_id' => $listingId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function clearBasket(): void
    {
        $this->authorizeDesk();
        DB::table('nova_marketing_basket_items')->where('user_id', Auth::id())->delete();
        $this->successMessage = 'Đã xóa các sản phẩm khỏi giỏ marketing của tài khoản này.';
    }

    public function removeUnavailableBasketItems(): void
    {
        $this->authorizeDesk();
        $userId = Auth::id();
        DB::table('nova_marketing_basket_items')
            ->where('user_id', $userId)
            ->whereNotIn('listing_id', $this->inventoryQuery()->select('real_estate_listings.id'))
            ->delete();

        $this->successMessage = 'Đã loại khỏi giỏ các sản phẩm không còn trong kho được duyệt. Sản phẩm còn khả dụng vẫn được giữ lại.';
    }

    public function startDraft(): void
    {
        $this->authorizeDesk();
        abort_if($this->basketListingIds()->isEmpty(), 422, 'Hãy chọn ít nhất một sản phẩm còn trong kho.');
        $this->resetValidation();
        $this->reset(['draftTitle', 'draftBody', 'editingDraftId', 'publishedUrl']);
        $this->showComposer = true;
        $this->channel = 'facebook';
    }

    public function saveDraft(): void
    {
        $this->authorizeDesk();
        $data = $this->validate([
            'channel' => ['required', Rule::in(['facebook', 'tiktok', 'zalo'])],
            'draftTitle' => ['nullable', 'string', 'max:180'],
            'draftBody' => ['required', 'string', 'min:10', 'max:10000'],
        ]);
        $listingIds = $this->basketListingIds();
        abort_if($listingIds->isEmpty(), 422, 'Giỏ marketing không còn sản phẩm khả dụng. Hãy chọn lại sản phẩm.');

        $draft = DB::transaction(function () use ($data, $listingIds): NovaMarketingDraft {
            $draft = NovaMarketingDraft::query()->create([
                'created_by_user_id' => Auth::id(),
                'channel' => $data['channel'],
                'title' => trim((string) $data['draftTitle']) ?: null,
                'body' => trim($data['draftBody']),
                'status' => 'draft',
            ]);
            $draft->listings()->sync($listingIds->all());
            NovaAuditLog::query()->create([
                'actor_user_id' => Auth::id(), 'event' => 'marketing.draft_created',
                'subject_type' => NovaMarketingDraft::class, 'subject_id' => $draft->id,
                'new_values' => ['channel' => $draft->channel, 'listing_ids' => $listingIds->all(), 'status' => $draft->status],
            ]);
            return $draft;
        });

        $this->editingDraftId = null;
        $this->showComposer = false;
        $this->draftTitle = '';
        $this->draftBody = '';
        $this->successMessage = 'Đã lưu nháp. Bài chưa được đăng; hãy sao chép nội dung để tự đăng trên kênh đã chọn.';
    }

    public function editDraft(int $draftId): void
    {
        $this->authorizeDesk();
        $draft = $this->ownedDraft($draftId);
        abort_unless($draft->status === 'draft', 403);
        $this->editingDraftId = $draft->id;
        $this->showComposer = true;
        $this->channel = $draft->channel;
        $this->draftTitle = $draft->title ?? '';
        $this->draftBody = $draft->body;
        $this->resetValidation();
    }

    public function updateDraft(): void
    {
        $this->authorizeDesk();
        $draft = $this->ownedDraft((int) $this->editingDraftId);
        abort_unless($draft->status === 'draft', 403);
        $data = $this->validate([
            'channel' => ['required', Rule::in(['facebook', 'tiktok', 'zalo'])],
            'draftTitle' => ['nullable', 'string', 'max:180'],
            'draftBody' => ['required', 'string', 'min:10', 'max:10000'],
        ]);
        $before = ['channel' => $draft->channel, 'title' => $draft->title, 'body' => $draft->body];
        $draft->update(['channel' => $data['channel'], 'title' => trim((string) $data['draftTitle']) ?: null, 'body' => trim($data['draftBody'])]);
        NovaAuditLog::query()->create([
            'actor_user_id' => Auth::id(), 'event' => 'marketing.draft_updated',
            'subject_type' => NovaMarketingDraft::class, 'subject_id' => $draft->id,
            'old_values' => $before, 'new_values' => ['channel' => $draft->channel, 'title' => $draft->title, 'body' => $draft->body],
        ]);
        $this->editingDraftId = null;
        $this->showComposer = false;
        $this->draftTitle = '';
        $this->draftBody = '';
        $this->successMessage = 'Đã cập nhật nội dung nháp.';
    }

    public function markPublished(int $draftId): void
    {
        $this->authorizeDesk();
        $this->validate(['publishedUrl' => ['required', 'url', 'max:2000']]);
        $draft = $this->ownedDraft($draftId);
        abort_unless($draft->status === 'draft', 403);
        $draft->update(['status' => 'published', 'published_url' => trim($this->publishedUrl), 'published_at' => now()]);
        NovaAuditLog::query()->create([
            'actor_user_id' => Auth::id(), 'event' => 'marketing.draft_marked_published',
            'subject_type' => NovaMarketingDraft::class, 'subject_id' => $draft->id,
            'old_values' => ['status' => 'draft'], 'new_values' => ['status' => 'published', 'published_url' => $draft->published_url],
        ]);
        $this->publishedUrl = '';
        $this->successMessage = 'Đã lưu đường dẫn bài đăng do bạn tự đăng.';
    }

    private function ownedDraft(int $draftId): NovaMarketingDraft
    {
        return NovaMarketingDraft::query()->where('created_by_user_id', Auth::id())->findOrFail($draftId);
    }

    private function basketListingIds()
    {
        $ids = DB::table('nova_marketing_basket_items')->where('user_id', Auth::id())->pluck('listing_id');
        if ($ids->isEmpty()) return collect();
        return $this->inventoryQuery()->whereIn('real_estate_listings.id', $ids)->pluck('real_estate_listings.id');
    }

    private function inventoryQuery(): Builder
    {
        return RealEstateListing::query()->novaInventory()->where('is_sold', false)
            ->with(['novaValuations' => fn ($query) => $query->where('valuation_type', 'approved_final')->where('status', 'approved')->reorder()->orderByDesc('reviewed_at')->orderByDesc('id')]);
    }

    private function authorizeDesk(): void
    {
        abort_unless(Auth::user()?->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])
            && Auth::user()->hasVerifiedNovaSession(), 403);
    }

    private function imageUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') return null;
        $path = trim($path);
        if (preg_match('/^https?:\/\//i', $path) || str_starts_with($path, '/storage/')) return $path;
        return Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    public function render()
    {
        $this->authorizeDesk();
        $listings = $this->inventoryQuery()
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $term = '%' . trim($this->search) . '%';
                $query->where(fn (Builder $search) => $search->where('title', 'like', $term)->orWhere('code', 'like', $term)->orWhere('province_name', 'like', $term)->orWhere('district_name', 'like', $term));
            })
            ->when($this->province !== '', fn (Builder $query) => $query->where('province_name', $this->province))
            ->orderByDesc('real_estate_listings.id')->paginate(10);

        $basketListings = $this->inventoryQuery()->whereIn('real_estate_listings.id', $this->basketListingIds())
            ->orderByDesc('real_estate_listings.id')->get();
        $storedBasketCount = DB::table('nova_marketing_basket_items')->where('user_id', Auth::id())->count();
        $basketIds = $basketListings->modelKeys();
        $basketListings->each(function (RealEstateListing $listing): void {
            $listing->setAttribute('nova_approved_price', $listing->novaValuations->first()?->amount);
            $listing->setAttribute('nova_preview_image', $this->imageUrl($listing->images[0] ?? null));
        });
        $listings->getCollection()->each(function (RealEstateListing $listing) use ($basketIds): void {
            $listing->setAttribute('nova_approved_price', $listing->novaValuations->first()?->amount);
            $listing->setAttribute('nova_preview_image', $this->imageUrl($listing->images[0] ?? null));
            $listing->setAttribute('in_marketing_basket', in_array($listing->id, $basketIds, true));
        });

        $provinces = $this->inventoryQuery()->whereNotNull('province_name')->distinct()->orderBy('province_name')->pluck('province_name');
        $drafts = NovaMarketingDraft::query()->where('created_by_user_id', Auth::id())->with('listings:id,title,code,province_name,district_name')->latest()->limit(12)->get();

        return view('livewire.nova.marketing-desk', compact('listings', 'basketListings', 'basketIds', 'storedBasketCount', 'provinces', 'drafts'))
            ->layout('components.layouts.nova', ['title' => 'Marketing thủ công']);
    }
}
