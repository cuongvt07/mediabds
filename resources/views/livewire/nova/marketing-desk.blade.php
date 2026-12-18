<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8">
    @if($successMessage)<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#0f3d2e]">{{ $successMessage }}</div>@endif

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div><p class="text-xs font-medium text-[#C9A227]">Kho BĐS · Nội dung truyền thông</p><h2 class="mt-1 text-lg font-semibold text-[#0f3d2e]">Giỏ sản phẩm và bài đăng nháp</h2><p class="mt-1 text-xs text-slate-500">Chọn sản phẩm đã duyệt. Nội dung được đăng thủ công trên Facebook, TikTok hoặc Zalo.</p></div>
            <div class="flex shrink-0 flex-wrap gap-2"><span class="inline-flex min-h-11 items-center rounded-xl bg-emerald-50 px-4 py-2 text-sm font-semibold text-[#0f3d2e]">{{ $basketListings->count() }} sản phẩm trong giỏ</span>@if($basketListings->isNotEmpty())<button wire:click="startDraft" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Soạn bài từ giỏ</button>@endif</div>
        </div>
    </section>

    @if($storedBasketCount > $basketListings->count())
        <div role="status" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><span>Một số sản phẩm trong giỏ đã rời kho hoặc không còn khả dụng; chúng bị loại khỏi nội dung mới.</span><button wire:click="removeUnavailableBasketItems" class="min-h-11 rounded-lg border border-amber-300 px-3 py-2 text-sm font-semibold">Loại sản phẩm không còn khả dụng</button></div>
    @endif

    @if($showComposer)
        <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex items-start justify-between gap-3"><div><h3 class="font-semibold text-[#0f3d2e]">{{ $editingDraftId ? 'Chỉnh sửa nháp' : 'Soạn nội dung thủ công' }}</h3><p class="mt-1 text-xs text-slate-500">Thông tin sản phẩm được gắn vào bài để người xem có ngữ cảnh. Nội dung do nhân viên tự viết và chịu trách nhiệm kiểm tra.</p></div><button type="button" wire:click="$set('showComposer', false)" class="min-h-11 rounded-lg px-3 text-sm text-slate-500">Đóng</button></div>
            <form wire:submit="{{ $editingDraftId ? 'updateDraft' : 'saveDraft' }}" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-medium text-slate-700">Kênh đăng<select wire:model="channel" class="mt-1 min-h-11 w-full rounded-xl border-slate-300"><option value="facebook">Facebook</option><option value="tiktok">TikTok</option><option value="zalo">Zalo</option></select>@error('channel')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label><label class="text-sm font-medium text-slate-700">Tiêu đề (không bắt buộc)<input wire:model="draftTitle" maxlength="180" class="mt-1 min-h-11 w-full rounded-xl border-slate-300">@error('draftTitle')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label></div>
                <label class="block text-sm font-medium text-slate-700">Nội dung bài đăng<textarea wire:model="draftBody" rows="7" maxlength="10000" placeholder="Tự nhập nội dung cho bài đăng..." class="mt-1 w-full rounded-xl border-slate-300"></textarea>@error('draftBody')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                @if(!$editingDraftId)<div class="rounded-xl bg-slate-50 p-4"><p class="text-sm font-semibold text-slate-700">Sản phẩm đính kèm</p><div class="mt-2 flex flex-wrap gap-2">@foreach($basketListings as $listing)<span class="rounded-full bg-white px-3 py-1.5 text-xs text-slate-700 ring-1 ring-slate-200">{{ $listing->code ?: 'SP-'.$listing->id }} · {{ $listing->title }}</span>@endforeach</div></div>@endif
                <div class="flex flex-wrap gap-2"><button class="min-h-11 rounded-xl bg-[#0f3d2e] px-5 py-2 text-sm font-semibold text-white">{{ $editingDraftId ? 'Lưu chỉnh sửa' : 'Lưu bài nháp' }}</button><button type="button" wire:click="$set('showComposer', false)" class="min-h-11 rounded-xl border border-slate-200 px-5 py-2 text-sm font-medium text-slate-700">Hủy</button></div>
            </form>
        </section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-[#0f3d2e]">Chọn sản phẩm vào giỏ</h3><p class="mt-1 text-xs text-slate-500">Danh sách chỉ gồm sản phẩm đang bán, đã được duyệt vào kho và có giá cuối được phê duyệt. Giỏ được lưu theo tài khoản và giữ nguyên khi chuyển trang.</p></div>
        <div class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-[1fr_240px]"><label><span class="sr-only">Tìm sản phẩm</span><input type="search" wire:model.live.debounce.300ms="search" placeholder="Tìm mã, tên, khu vực" class="w-full rounded-xl border-slate-300 text-sm"></label><select wire:model.live="province" aria-label="Lọc tỉnh thành" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="">Tất cả tỉnh/thành</option>@foreach($provinces as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach</select></div>
        @if($listings->isEmpty())
            <div class="px-6 py-12 text-center"><p class="font-medium text-slate-700">Không có sản phẩm khả dụng</p><p class="mt-1 text-sm text-slate-500">Điều chỉnh bộ lọc hoặc kiểm tra kho NOVA.</p></div>
        @else
            <div class="grid gap-4 p-4 sm:grid-cols-2 xl:grid-cols-3 sm:p-5">
                @foreach($listings as $listing)
                    <article class="overflow-hidden rounded-2xl border {{ $listing->in_marketing_basket ? 'border-emerald-700 ring-1 ring-emerald-700' : 'border-slate-200' }} bg-white">
                        @if($listing->nova_preview_image)<img src="{{ $listing->nova_preview_image }}" alt="{{ $listing->title }}" loading="lazy" class="h-40 w-full bg-slate-100 object-cover">@else<div class="grid h-32 place-items-center bg-emerald-50 text-[#0f3d2e]"><x-nova-icon name="icon-kho-bds" class="h-10 w-10 opacity-50"/></div>@endif
                        <div class="space-y-2 p-4"><div class="flex flex-wrap items-center gap-2"><span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-medium text-[#0f3d2e]">{{ $listing->type === 'rent' || $listing->type === 'Cho thuê' ? 'Cho thuê' : 'Cần bán' }}</span><span class="text-xs text-slate-500">{{ $listing->code ?: 'SP-'.$listing->id }}</span></div><h4 class="line-clamp-2 min-h-12 font-semibold text-slate-900">{{ $listing->title }}</h4><p class="text-sm text-slate-600">{{ collect([$listing->ward_name, $listing->district_name, $listing->province_name])->filter()->join(', ') }}</p><div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3"><span class="text-sm font-semibold text-[#0f3d2e]">{{ number_format((float) $listing->nova_approved_price, 0, ',', '.') }} đ</span><button wire:click="toggleListing({{ $listing->id }})" class="min-h-11 rounded-xl px-4 py-2 text-sm font-semibold {{ $listing->in_marketing_basket ? 'border border-slate-200 text-slate-700' : 'bg-[#0f3d2e] text-white' }}">{{ $listing->in_marketing_basket ? 'Bỏ khỏi giỏ' : 'Chọn sản phẩm' }}</button></div></div>
                    </article>
                @endforeach
            </div>
            <div class="border-t border-slate-100 p-4">{{ $listings->links() }}</div>
        @endif
    </section>

    @if($basketListings->isNotEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><div class="flex flex-wrap items-center justify-between gap-3"><div><h3 class="font-semibold text-[#0f3d2e]">Giỏ của tôi</h3><p class="mt-1 text-xs text-slate-500">Các sản phẩm đã chọn được lưu riêng cho tài khoản NOVA đang đăng nhập.</p></div><button wire:click="clearBasket" wire:confirm="Xóa toàn bộ sản phẩm khỏi giỏ marketing?" class="min-h-11 rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-700">Xóa giỏ</button></div><div class="mt-4 divide-y divide-slate-100">@foreach($basketListings as $listing)<div class="flex flex-wrap items-center justify-between gap-3 py-3"><div><p class="text-sm font-medium text-slate-800">{{ $listing->title }}</p><p class="mt-1 text-xs text-slate-500">{{ $listing->code ?: 'SP-'.$listing->id }} · {{ collect([$listing->district_name, $listing->province_name])->filter()->join(', ') }}</p></div><button wire:click="toggleListing({{ $listing->id }})" class="min-h-11 rounded-lg px-3 text-sm font-medium text-red-700 hover:bg-red-50">Bỏ chọn</button></div>@endforeach</div></section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-[#0f3d2e]">Bài đăng của tôi</h3><p class="mt-1 text-xs text-slate-500">Ghi “Đã đăng” chỉ sau khi bạn tự đăng bên ngoài NOVA và lưu đường dẫn bài viết.</p></div>
        @if($drafts->isEmpty())<div class="px-5 py-10 text-center text-sm text-slate-500">Bạn chưa lưu bài đăng nào.</div>@else
            <div class="divide-y divide-slate-100">@foreach($drafts as $draft)<article class="space-y-3 p-5"><div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-slate-900">{{ $draft->title ?: 'Bài đăng chưa đặt tiêu đề' }}</h4><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700">{{ ['facebook' => 'Facebook', 'tiktok' => 'TikTok', 'zalo' => 'Zalo'][$draft->channel] ?? $draft->channel }}</span><span class="rounded-full px-2.5 py-1 text-xs {{ $draft->status === 'published' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $draft->status === 'published' ? 'Đã đăng thủ công' : 'Bản nháp · chưa đăng' }}</span><span class="text-xs text-slate-500">{{ $draft->updated_at->format('d/m/Y H:i') }}</span></div>
                    <div class="flex flex-wrap gap-2">@foreach($draft->listings as $listing)<span class="rounded-full bg-slate-50 px-2.5 py-1 text-xs text-slate-600">{{ $listing->code ?: 'SP-'.$listing->id }} · {{ $listing->title }}</span>@endforeach</div>
                    <div x-data="{ copied: false }" class="grid gap-3 md:grid-cols-[1fr_auto] md:items-start"><textarea x-ref="postContent" readonly rows="4" class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm leading-6">{{ $draft->body }}</textarea><button type="button" x-on:click="navigator.clipboard.writeText($refs.postContent.value).then(() => { copied = true; setTimeout(() => copied = false, 1800) })" class="min-h-11 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700"><span x-text="copied ? 'Đã sao chép' : 'Sao chép nội dung'"></span></button></div>
                    @if($draft->status === 'draft')<div class="flex flex-wrap items-center gap-2"><button wire:click="editDraft({{ $draft->id }})" class="min-h-11 rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Sửa nháp</button><form wire:submit="markPublished({{ $draft->id }})" class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row"><input type="url" wire:model="publishedUrl" placeholder="Dán URL sau khi bạn tự đăng" class="min-h-11 min-w-0 flex-1 rounded-xl border-slate-300 text-sm"> <button class="min-h-11 rounded-lg bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Lưu trạng thái đã đăng</button></form></div>@if($errors->has('publishedUrl'))<p class="text-xs text-red-600">{{ $errors->first('publishedUrl') }}</p>@endif
                    @else<p class="text-sm text-emerald-800">Đã ghi nhận ngày {{ $draft->published_at?->format('d/m/Y H:i') }} · <a class="break-all underline" href="{{ $draft->published_url }}" target="_blank" rel="noopener">Mở bài đăng đã lưu</a></p>@endif
                </article>@endforeach</div>
        @endif
    </section>
</div>
