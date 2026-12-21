<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8">
    @if($changeMessage)<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ $changeMessage }}</div>@endif
    @if(auth()->user()->hasNovaRole(['admin']))
        <section class="rounded-2xl border border-amber-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-3 flex items-center justify-between"><h2 class="font-semibold text-slate-900">Yêu cầu chỉnh sửa chờ duyệt</h2><span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ $pendingChanges->count() }}</span></div>
            @forelse($pendingChanges as $change)
                <article class="mb-3 rounded-xl border border-slate-200 p-4 last:mb-0">
                    <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs text-slate-500">{{ $change->listing->code ?: 'SP-'.$change->listing_id }} · {{ $change->requester->name }}</p><h3 class="mt-1 font-semibold text-slate-900">{{ $change->listing->title }}</h3></div><p class="text-xs text-slate-500">{{ $change->created_at?->format('d/m/Y H:i') }}</p></div>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($change->changes as $field => $pair)<div class="rounded-lg bg-slate-50 p-3 text-xs"><span class="font-semibold text-slate-700">{{ ['title'=>'Tiêu đề','description'=>'Mô tả','legal_status'=>'Pháp lý','area'=>'Diện tích','asking_price'=>'Giá chào','price_unit'=>'Đơn vị giá','video_link'=>'Video','media'=>'Ảnh/video'][$field] ?? $field }}</span><p class="mt-1 break-words text-slate-600">{{ is_array($pair['old'] ?? null) ? 'Đã có '.($pair['old'] ?? 0).' tệp' : ($pair['old'] ?? '—') }} → {{ is_array($pair['new'] ?? null) ? 'Thêm '.($pair['new'] ?? 0).' tệp' : ($pair['new'] ?? '—') }}</p></div>@endforeach</div>
                    <p class="mt-3 text-sm text-slate-700"><span class="font-semibold">Lý do:</span> {{ $change->reason }}</p>
                    <div class="mt-3 flex flex-col gap-2 sm:flex-row"><input type="text" wire:model="reviewNote" placeholder="Ghi chú duyệt / lý do từ chối" class="min-w-0 flex-1 rounded-xl border-slate-300 text-sm"><button type="button" wire:click="reviewChangeRequest({{ $change->id }}, 'approve')" class="rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Duyệt</button><button type="button" wire:click="reviewChangeRequest({{ $change->id }}, 'reject')" class="rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-700">Từ chối</button></div>
                    @error('reviewNote')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </article>
            @empty <p class="text-sm text-slate-500">Không có yêu cầu chỉnh sửa đang chờ.</p> @endforelse
        </section>
    @endif
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Thống kê kho sản phẩm">
        @foreach([['Tổng sản phẩm', $stats['total'], 'from-emerald-50 to-teal-50 border-emerald-100', 'text-emerald-700'], ['Đang khai thác', $stats['active'], 'from-amber-50 to-yellow-50 border-amber-100', 'text-amber-700'], ['Đã giao dịch', $stats['sold'], 'from-sky-50 to-indigo-50 border-sky-100', 'text-sky-700'], ['Cho thuê', $stats['rent'], 'from-violet-50 to-fuchsia-50 border-violet-100', 'text-violet-700']] as [$label, $value, $tone, $ink])
            <div class="flex items-center gap-3 rounded-2xl border bg-gradient-to-br p-4 shadow-sm {{ $tone }}"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/80 {{ $ink }}"><x-nova-icon name="icon-kho-bds" class="h-6 w-6"/></span><div><p class="text-xs text-slate-600">{{ $label }}</p><p class="text-2xl font-extrabold text-[#0f3d2e]">{{ $value }}</p></div></div>
        @endforeach
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1.6fr)_repeat(4,minmax(0,1fr))_auto_auto]">
            <label class="relative sm:col-span-2 xl:col-span-1"><span class="sr-only">Tìm sản phẩm</span><x-nova-icon name="icon-tim-kiem" class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-slate-400"/><input type="search" wire:model.live.debounce.350ms="search" placeholder="Tìm mã, tên, khu vực" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm"></label>
            <select wire:model.live="propertyType" aria-label="Loại bất động sản" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Tất cả loại hình</option>@foreach(['Đất nền', 'Nhà phố', 'Căn hộ', 'Biệt thự', 'Mặt bằng'] as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select>
            <select wire:model.live="transactionType" aria-label="Nhu cầu giao dịch" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Mua và thuê</option><option value="sale">Cần bán</option><option value="rent">Cho thuê</option></select>
            <select wire:model.live="province" aria-label="Tỉnh thành" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Tất cả khu vực</option>@foreach($provinces as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach</select>
            <select wire:model.live="availability" aria-label="Trạng thái khai thác" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"><option value="active">Đang khai thác</option><option value="sold">Đã giao dịch</option><option value="all">Tất cả trạng thái</option></select>
            <button type="button" wire:click="clearFilters" class="min-h-11 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Xóa bộ lọc</button>
            <a href="{{ route('nova.marketing') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0f6b45] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0f3d2e]">Giỏ marketing</a>
            <div class="grid grid-cols-2 gap-3 sm:col-span-2 xl:col-span-7">
                <label><span class="sr-only">Giá tối thiểu (VND)</span><input type="number" min="0" wire:model.live.debounce.400ms="minPrice" placeholder="Giá từ (VND)" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></label>
                <label><span class="sr-only">Giá tối đa (VND)</span><input type="number" min="0" wire:model.live.debounce.400ms="maxPrice" placeholder="Giá đến (VND)" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></label>
            </div>
        </div>
        <p class="mt-3 text-xs text-slate-500"><span class="font-semibold text-[#0f3d2e]">{{ $listings->total() }}</span> sản phẩm phù hợp · chỉ gồm sản phẩm đã xác minh, được Admin duyệt và có giá cuối.</p>
    </section>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_31rem] xl:items-start">
    <div class="min-w-0 space-y-4">
    @if($listings->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-[#0f3d2e]"><x-nova-icon name="icon-kho-bds" class="h-7 w-7"/></div>
            <h3 class="mt-4 font-semibold text-slate-900">Chưa có sản phẩm phù hợp</h3>
            <p class="mt-1 text-sm text-slate-500">Kho chỉ nhận sản phẩm đã xác minh, được duyệt và có giá cuối đã phê duyệt.</p>
        </section>
    @else
        <section class="space-y-3" aria-label="Danh sách sản phẩm">
            @foreach($listings as $listing)
                @php($isRent = in_array($listing->type, ['rent', 'Cho thuê'], true))
                @php($photoCount = count((array) ($listing->images ?? [])))
                @php($perSqm = (! $isRent && (float) $listing->area > 0 && $listing->nova_approved_price) ? $listing->nova_approved_price / (float) $listing->area / 1000000 : null)
                <article class="group grid grid-cols-[6.5rem_minmax(0,1fr)] gap-3 rounded-2xl border bg-white p-2.5 shadow-sm transition hover:shadow-md sm:grid-cols-[11rem_minmax(0,1fr)] sm:gap-4 sm:p-3 {{ $selectedListingId === $listing->id ? 'border-[#C9A227] ring-2 ring-[#C9A227]/40' : 'border-slate-200' }}">
                    <button type="button" wire:click="showListing({{ $listing->id }})" class="relative block overflow-hidden rounded-xl bg-slate-100 text-left" aria-label="Xem chi tiết {{ $listing->title }}">
                        @if($listing->nova_preview_image)<img src="{{ $listing->nova_preview_image }}" alt="" loading="lazy" class="h-full min-h-28 w-full object-cover sm:h-32">@else<span class="grid h-28 place-items-center bg-gradient-to-br from-emerald-50 to-slate-100 text-[#0f3d2e] sm:h-32"><x-nova-icon name="icon-kho-bds" class="h-9 w-9 opacity-50"/></span>@endif
                        @if($listing->vip_tier)<span class="absolute left-2 top-2 rounded-md bg-[#0f6b45] px-2 py-0.5 text-[11px] font-bold text-white">Nổi bật</span>@endif
                        @if($photoCount)<span class="absolute bottom-2 right-2 rounded-md bg-slate-900/70 px-1.5 py-0.5 text-[11px] font-semibold text-white">{{ $photoCount }} ảnh</span>@endif
                    </button>
                    <div class="min-w-0 py-0.5">
                        <div class="flex items-start justify-between gap-2"><h3 class="line-clamp-2 font-bold leading-5 text-slate-900 sm:text-lg sm:leading-6">{{ $listing->title }}</h3><span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $listing->is_sold ? 'bg-amber-100 text-amber-900' : ($isRent ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800') }}">{{ $listing->is_sold ? 'Đã giao dịch' : ($isRent ? 'Cho thuê' : 'Đang bán') }}</span></div>
                        <p class="mt-1 truncate text-xs text-slate-500 sm:text-sm">{{ collect([$listing->ward_name, $listing->district_name, $listing->province_name])->filter()->join(', ') }} · {{ $listing->code ?: 'SP-'.$listing->id }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-xs text-slate-700"><span class="rounded-md bg-slate-100 px-2 py-1">{{ $listing->property_type }}</span>@if($listing->novaApartment)<span class="rounded-md bg-amber-100 px-2 py-1 text-amber-900">{{ $listing->novaApartment->project_name }}@if($listing->novaApartment->tower) · {{ $listing->novaApartment->tower }}@endif</span>@endif@if($listing->bedrooms)<span class="rounded-md bg-slate-100 px-2 py-1">{{ $listing->bedrooms }} PN</span>@endif @if($listing->toilets)<span class="rounded-md bg-slate-100 px-2 py-1">{{ $listing->toilets }} WC</span>@endif<span class="rounded-md bg-slate-100 px-2 py-1">{{ number_format((float) $listing->area, 1, ',', '.') }} m²</span>@if($listing->front_width)<span class="rounded-md bg-slate-100 px-2 py-1">Ngang {{ number_format((float) $listing->front_width, 1, ',', '.') }} m</span>@endif</div>
                        <div class="mt-2 flex items-end justify-between gap-3"><div><p class="text-lg font-extrabold text-[#0f6b45] sm:text-xl">{{ number_format((float) $listing->nova_approved_price, 0, ',', '.') }} đ</p>@if($perSqm)<p class="text-xs text-slate-500">({{ number_format($perSqm, 1, ',', '.') }} tr/m²)</p>@endif</div><button type="button" wire:click="showListing({{ $listing->id }})" class="shrink-0 rounded-xl border border-[#0f3d2e] px-3 py-2 text-xs font-semibold text-[#0f3d2e] hover:bg-emerald-50">Chi tiết</button></div>
                    </div>
                </article>
            @endforeach
        </section>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">{{ $listings->links() }}</div>
    @endif
    </div>

    @unless($selectedListing)
        <aside class="hidden rounded-2xl border border-dashed border-slate-300 bg-white/70 px-6 py-16 text-center xl:block" aria-label="Chi tiết sản phẩm"><div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-[#0f3d2e]"><x-nova-icon name="icon-kho-bds" class="h-7 w-7"/></div><h3 class="mt-4 font-semibold text-slate-900">Chọn một sản phẩm</h3><p class="mt-1 text-sm text-slate-500">Bấm vào sản phẩm bên trái để xem ảnh, thông tin chi tiết, pháp lý và lịch sử.</p></aside>
    @endunless

    @if($selectedListing)
        @php($selRent = in_array($selectedListing->type, ['rent', 'Cho thuê'], true))
        @php($selPerSqm = (! $selRent && (float) $selectedListing->area > 0 && $selectedListing->nova_approved_price) ? $selectedListing->nova_approved_price / (float) $selectedListing->area / 1000000 : null)
        @php($specs = array_filter([['PN', $selectedListing->bedrooms], ['WC', $selectedListing->toilets], ['m²', $selectedListing->area ? number_format((float) $selectedListing->area, 1, ',', '.') : null], ['Hướng', $selectedListing->direction], ['Tầng', $selectedListing->floors], ['Ngang (m)', $selectedListing->front_width ? number_format((float) $selectedListing->front_width, 1, ',', '.') : null]], fn ($spec) => filled($spec[1])))
        <div class="fixed inset-0 z-40 flex items-end justify-center overflow-y-auto bg-slate-950/60 p-0 sm:items-center sm:p-5 xl:static xl:z-auto xl:block xl:overflow-visible xl:bg-transparent xl:p-0" role="dialog" aria-modal="true" aria-labelledby="inventory-detail-title">
            <section class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl xl:sticky xl:top-20 xl:max-h-[calc(100vh-6rem)] xl:max-w-none xl:border xl:border-slate-200 xl:shadow-sm">
                <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-100 bg-white/95 px-4 py-3 backdrop-blur sm:px-5"><div class="min-w-0"><p class="text-[11px] font-bold uppercase tracking-wider text-[#C9A227]">{{ $selectedListing->code ?: 'SP-'.$selectedListing->id }}</p><h2 id="inventory-detail-title" class="truncate text-base font-bold text-[#0f3d2e]">{{ $selectedListing->title }}</h2></div><button type="button" wire:click="closeListing" aria-label="Đóng chi tiết" class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-2xl text-slate-500 hover:bg-slate-100">&times;</button></header>
                <div role="tablist" aria-label="Chi tiết sản phẩm" class="flex gap-1.5 overflow-x-auto bg-emerald-50/50 px-3 py-2.5 sm:px-4">
                    @foreach(['info' => 'Thông tin chi tiết', 'images' => 'Hình ảnh ('.$selectedImages->count().')', 'legal' => 'Pháp lý', 'history' => 'Lịch sử'] as $tabKey => $tabLabel)
                        <button type="button" role="tab" aria-selected="{{ $detailTab === $tabKey ? 'true' : 'false' }}" wire:click="setDetailTab('{{ $tabKey }}')" class="min-h-10 shrink-0 rounded-xl px-3.5 py-2 text-sm font-semibold transition {{ $detailTab === $tabKey ? 'bg-[#0f6b45] text-white shadow-sm' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-emerald-50' }}">{{ $tabLabel }}</button>
                    @endforeach
                </div>
                <div class="space-y-5 p-4 sm:p-5">
                    @if($detailTab === 'images')
                        @if($selectedImages->isNotEmpty())<div class="grid gap-3 sm:grid-cols-2">@foreach($selectedImages as $image)<img src="{{ $image }}" alt="Ảnh {{ $selectedListing->title }} {{ $loop->iteration }}" loading="lazy" class="h-52 w-full rounded-xl bg-slate-100 object-cover">@endforeach</div>@else<p class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">Sản phẩm này chưa có ảnh.</p>@endif
                    @elseif($detailTab === 'legal')
                        <section class="space-y-3"><div class="rounded-xl bg-slate-50 p-4"><p class="text-xs text-slate-500">Tình trạng pháp lý</p><p class="mt-1 text-lg font-bold text-[#0f3d2e]">{{ $selectedListing->novaWorkflow?->legal_status ?: 'Chưa ghi nhận' }}</p></div><p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-5 text-amber-900">Đây là tình trạng do người lấy nguồn khai báo và đã qua xác minh hồ sơ. Giấy tờ gốc và ghi chú pháp lý chi tiết chỉ xem trong luồng nghiệp vụ được phân quyền.</p>
                            <div class="rounded-xl border border-slate-200 p-4"><p class="text-sm font-semibold text-slate-900">Giấy tờ gốc (PDF)</p>
                                @if($documentCount === 0)<p class="mt-1 text-xs text-slate-500">Hồ sơ này chưa đính kèm giấy tờ dạng PDF.</p>
                                @elseif($documentAccess && in_array($documentAccess['state'], ['direct', 'granted'], true))
                                    <p class="mt-1 text-xs text-slate-500">@if($documentAccess['grant'])Quyền mở đến {{ $documentAccess['grant']->expires_at->format('H:i d/m/Y') }}. @endif Mỗi lần mở đều được ghi vào nhật ký kiểm toán.</p>
                                    <div class="mt-2 flex flex-wrap gap-2">@for($d = 0; $d < $documentCount; $d++)<a href="{{ route('nova.document', ['listing' => $selectedListing->id, 'index' => $d]) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded-xl border border-[#0f3d2e] px-4 py-2 text-sm font-semibold text-[#0f3d2e] hover:bg-emerald-50">Xem bản gốc {{ $d + 1 }}</a>@endfor</div>
                                @else
                                    @if($documentAccess && $documentAccess['state'] === 'pending')
                                        <div class="mt-1 flex flex-wrap items-center gap-3"><p class="text-xs text-slate-600">Có {{ $documentCount }} tệp giấy tờ gốc. Yêu cầu xem giấy tờ gửi lúc {{ $documentAccess['request']->created_at->format('H:i d/m') }} đang chờ Admin duyệt.</p><button type="button" wire:click="cancelAccessRequest({{ $documentAccess['request']->id }})" wire:confirm="Hủy yêu cầu xem giấy tờ gốc?" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Hủy yêu cầu</button></div>
                                    @else
                                        <div class="mt-1 flex flex-wrap items-center gap-3"><p class="text-xs text-slate-600">Có {{ $documentCount }} tệp giấy tờ gốc. Quyền xem thông tin chủ nhà không mở được giấy tờ; cần xin riêng, Admin duyệt và quyền chỉ kéo dài 1–2 giờ.</p><button type="button" wire:click="openAccessRequest('document.view')" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Xin quyền xem giấy tờ gốc</button></div>
                                    @endif
                                @endif
                            </div></section>
                    @elseif($detailTab === 'history')
                        @if($history->isEmpty())<p class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">Chưa có mốc nào được ghi nhận.</p>@else
                            <ol class="relative space-y-4 border-l-2 border-emerald-100 pl-5">@foreach($history as $event)<li class="relative"><span class="absolute -left-[1.6rem] top-1 h-3 w-3 rounded-full ring-4 ring-white {{ $event['tone'] === 'warn' ? 'bg-red-400' : ($event['tone'] === 'wait' ? 'bg-amber-400' : 'bg-[#0f6b45]') }}"></span><p class="text-sm font-semibold text-slate-900">{{ $event['label'] }}</p>@if($event['note'])<p class="text-xs text-slate-600">{{ $event['note'] }}</p>@endif<p class="text-xs text-slate-400">{{ $event['at']?->format('H:i d/m/Y') }}</p></li>@endforeach</ol>
                        @endif
                    @else
                        <div x-data="{ i: 0, n: {{ $selectedImages->count() }} }" class="relative overflow-hidden rounded-xl bg-slate-100">
                            @if($selectedImages->isNotEmpty())
                                @foreach($selectedImages as $image)<img x-show="i === {{ $loop->index }}" @if(! $loop->first) x-cloak @endif src="{{ $image }}" alt="Ảnh {{ $selectedListing->title }} {{ $loop->iteration }}" class="h-56 w-full object-cover sm:h-72">@endforeach
                                @if($selectedImages->count() > 1)<div class="absolute bottom-3 right-3 flex items-center gap-2 rounded-full bg-white/90 px-2 py-1 text-sm font-semibold shadow"><button type="button" @click="i = (i - 1 + n) % n" aria-label="Ảnh trước" class="grid h-7 w-7 place-items-center rounded-full hover:bg-slate-100">‹</button><span x-text="(i + 1) + '/' + n"></span><button type="button" @click="i = (i + 1) % n" aria-label="Ảnh sau" class="grid h-7 w-7 place-items-center rounded-full hover:bg-slate-100">›</button></div>@endif
                            @else<div class="grid h-48 place-items-center text-sm text-slate-500">Chưa có ảnh sản phẩm</div>@endif
                        </div>
                        <div><div class="flex items-start justify-between gap-3"><h3 class="text-xl font-extrabold leading-7 text-[#0f3d2e]">{{ $selectedListing->title }}</h3><span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $selectedListing->is_sold ? 'bg-amber-100 text-amber-900' : ($selRent ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800') }}">{{ $selectedListing->is_sold ? 'Đã giao dịch' : ($selRent ? 'Cho thuê' : 'Đang bán') }}</span></div><p class="mt-1 text-sm text-slate-600">{{ collect([$selectedListing->ward_name, $selectedListing->district_name, $selectedListing->province_name])->filter()->join(', ') }}</p></div>
                        @if(count($specs))<dl class="flex flex-wrap gap-2">@foreach($specs as [$specLabel, $specValue])<div class="min-w-[4.5rem] flex-1 rounded-xl bg-slate-50 px-3 py-2 text-center"><dd class="font-bold text-slate-900">{{ $specValue }}</dd><dt class="text-[11px] text-slate-500">{{ $specLabel }}</dt></div>@endforeach</dl>@endif
                        <div class="flex flex-wrap items-end gap-x-3"><p class="text-2xl font-extrabold text-[#0f6b45]">{{ number_format((float) $selectedListing->nova_approved_price, 0, ',', '.') }} đ</p>@if($selPerSqm)<p class="text-sm text-slate-500">({{ number_format($selPerSqm, 1, ',', '.') }} tr/m²)</p>@endif<p class="w-full text-[11px] text-slate-500">Giá cuối đã duyệt</p></div>
                        <div class="grid grid-cols-2 gap-3"><button type="button" x-data @click="document.getElementById('owner-contact')?.scrollIntoView({ behavior: 'smooth', block: 'center' })" class="min-h-11 rounded-xl bg-[#0f6b45] px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-[#0f3d2e]">Liên hệ chủ nhà</button><a href="{{ route('nova.marketing') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-gradient-to-r from-[#C9A227] to-[#E3C565] px-4 py-2.5 text-sm font-bold text-[#0f3d2e] shadow-sm">Giỏ marketing</a></div>
                        <div class="grid gap-3 sm:grid-cols-2"><div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Loại hình</p><p class="mt-0.5 text-sm font-medium text-slate-800">{{ $selectedListing->property_type }}{{ $selectedListing->novaWorkflow?->land_type ? ' · '.$selectedListing->novaWorkflow->land_type : '' }}</p></div>@if($selectedListing->novaWorkflow?->construction_area)<div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Diện tích xây dựng</p><p class="mt-0.5 text-sm font-medium text-slate-800">{{ number_format((float) $selectedListing->novaWorkflow->construction_area, 1, ',', '.') }} m²</p></div>@endif @if($selectedListing->novaWorkflow?->usable_area)<div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-slate-500">Tổng diện tích sử dụng</p><p class="mt-0.5 text-sm font-medium text-slate-800">{{ number_format((float) $selectedListing->novaWorkflow->usable_area, 1, ',', '.') }} m²</p></div>@endif</div>
                        @if($selectedListing->novaApartment)@php($apt = $selectedListing->novaApartment)<section class="rounded-2xl border border-amber-100 bg-amber-50/40 p-4" aria-labelledby="apt-title"><h3 id="apt-title" class="font-semibold text-slate-800">Thông tin căn hộ</h3><dl class="mt-3 grid gap-x-4 gap-y-2 text-sm sm:grid-cols-2">@foreach([['Dự án', $apt->project_name], ['Tòa / tháp', $apt->tower], ['Loại căn', $apt->unit_type], ['Tầng', $apt->floor_level], ['Diện tích thông thủy', $apt->net_area ? number_format((float) $apt->net_area, 1, ',', '.').' m²' : null], ['Diện tích tim tường', $apt->gross_area ? number_format((float) $apt->gross_area, 1, ',', '.').' m²' : null], ['Hướng ban công', $apt->balcony_direction], ['View', $apt->view_type], ['Sổ hồng', $apt->red_book], ['Hợp đồng mua bán', $apt->sale_contract], ['Thời hạn sở hữu', $apt->ownership_term], ['Thế chấp', $apt->mortgage_status]] as [$aptLabel, $aptValue])@if(filled($aptValue))<div class="flex justify-between gap-3 border-b border-amber-100/70 py-1"><dt class="text-slate-500">{{ $aptLabel }}</dt><dd class="text-right font-medium text-slate-900">{{ $aptValue }}</dd></div>@endif @endforeach</dl></section>@endif
                        @if($selectedListing->description)<section><h3 class="font-semibold text-slate-800">Mô tả</h3><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $selectedListing->description }}</p></section>@endif
                        @php($pendingForListing = \App\Models\NovaListingChangeRequest::query()->where('listing_id', $selectedListing->id)->where('status', 'pending')->exists())
                        @if($canProposeChange)
                            @if(! $pendingForListing)<button type="button" wire:click="openChangeRequest" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white">Đề xuất chỉnh sửa</button>@else<p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Đề xuất chỉnh sửa đang chờ Admin duyệt.</p>@endif
                        @endif
                        @if($changeError)<p class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $changeError }}</p>@endif

                    @if($contactAccess)
                        @php($ownerContactState = $contactAccess['state'])
                        <section id="owner-contact" class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4" aria-labelledby="owner-contact-title">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div><h3 id="owner-contact-title" class="flex items-center gap-2 font-semibold text-[#0f3d2e]"><x-nova-icon name="icon-bao-mat" class="h-5 w-5"/>Thông tin chủ nhà · được bảo vệ</h3><p class="mt-1 text-xs text-slate-600">Mỗi lần xem đều được ghi nhật ký. Quyền xem có thời hạn và tự hết hạn.</p></div>
                                @if($ownerContactState === 'direct')<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Bạn có quyền xem</span>
                                @elseif($ownerContactState === 'granted')<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Còn hiệu lực đến {{ $contactAccess['grant']->expires_at->format('H:i d/m') }}</span>
                                @elseif($ownerContactState === 'pending')<span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900">Đang chờ Admin duyệt</span>
                                @else<span class="rounded-full bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700">Chưa có quyền xem</span>@endif
                            </div>
                            @if($contact)
                                <dl class="mt-3 grid gap-3 sm:grid-cols-2"><div class="rounded-xl bg-white p-3"><dt class="text-xs text-slate-500">Chủ nhà</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $contact['name'] ?: 'Chưa ghi nhận' }}</dd></div><div class="rounded-xl bg-white p-3"><dt class="text-xs text-slate-500">Số điện thoại</dt><dd class="mt-0.5 text-lg font-bold text-[#0f3d2e]">@if($contact['phone'])<a href="tel:{{ $contact['phone'] }}" class="underline decoration-dotted">{{ $contact['phone'] }}</a>@else Chưa ghi nhận @endif</dd></div></dl>
                                <button type="button" wire:click="hideContact" class="mt-3 min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Ẩn thông tin</button>
                            @elseif(in_array($ownerContactState, ['direct', 'granted'], true))
                                <div class="mt-3 flex flex-wrap items-center gap-3"><span class="rounded-xl bg-white px-4 py-3 font-mono text-sm tracking-widest text-slate-500" aria-label="Số điện thoại đang ẩn">••••• ••• •••</span><button type="button" wire:click="revealContact" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Hiện thông tin liên hệ</button></div>
                            @elseif($ownerContactState === 'pending')
                                <div class="mt-3 flex flex-wrap items-center gap-3"><p class="text-sm text-slate-700">Yêu cầu của bạn gửi lúc {{ $contactAccess['request']->created_at->format('H:i d/m') }} đang chờ duyệt.</p><button type="button" wire:click="cancelAccessRequest({{ $contactAccess['request']->id }})" wire:confirm="Hủy yêu cầu xem thông tin liên hệ?" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Hủy yêu cầu</button></div>
                            @else
                                <div class="mt-3 space-y-3">
                                    <span class="inline-block rounded-xl bg-white px-4 py-3 font-mono text-sm tracking-widest text-slate-400" aria-label="Số điện thoại đang ẩn">••••• ••• •••</span>
                                    @php($last = $contactAccess['request'])
                                    @if($last && $last->displayState() === 'rejected')<p class="rounded-xl bg-red-50 p-3 text-sm text-red-800">Yêu cầu gần nhất bị từ chối{{ $last->review_note ? ': '.$last->review_note : '.' }}</p>
                                    @elseif($last && $last->displayState() === 'revoked')<p class="rounded-xl bg-red-50 p-3 text-sm text-red-800">Quyền xem đã bị thu hồi{{ $last->revoke_reason ? ': '.$last->revoke_reason : '.' }}</p>
                                    @elseif($last && $last->displayState() === 'expired')<p class="rounded-xl bg-slate-100 p-3 text-sm text-slate-700">Quyền xem trước đó đã hết hạn lúc {{ $last->expires_at->format('H:i d/m') }}.</p>@endif
                                    <button type="button" wire:click="openAccessRequest" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Xin quyền xem thông tin liên hệ</button>
                                </div>
                            @endif
                            @if($accessMessage)<p role="status" class="mt-3 rounded-xl bg-emerald-100 p-3 text-sm text-emerald-900">{{ $accessMessage }}</p>@endif
                            @if($accessError)<p role="alert" class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $accessError }}</p>@endif
                        </section>
                    @endif
                        <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-5 text-amber-900">Thông tin liên hệ chủ nhà, địa chỉ chính xác và hồ sơ pháp lý chi tiết chỉ xem trong luồng nghiệp vụ được phân quyền.</p>
                    @endif
                </div>
            </section>
        </div>
    @endif
    </div>
    @if($selectedListing && $showChangeRequest)
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/60 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="change-request-title">
            <section class="w-full max-w-3xl rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-6">
                <h2 id="change-request-title" class="text-lg font-semibold text-[#0f3d2e]">Đề xuất chỉnh sửa sản phẩm</h2><p class="mb-4 mt-1 text-xs text-slate-600">Thông tin chỉ áp dụng sau khi Admin duyệt. Giá cuối đã duyệt được bảo toàn.</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="text-xs font-medium">Tiêu đề<input wire:model="changeForm.title" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label><label class="text-xs font-medium">Tình trạng pháp lý<input wire:model="changeForm.legal_status" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label>
                    <label class="text-xs font-medium">Diện tích đất (m²)<input type="number" step="0.01" wire:model="changeForm.area" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label><div class="grid grid-cols-[1fr_100px] gap-2"><label class="text-xs font-medium">Giá chào<input type="number" step="any" wire:model="changeForm.asking_price" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label><label class="text-xs font-medium">Đơn vị<select wire:model="changeForm.price_unit" class="mt-1 w-full rounded-xl border-slate-300 text-sm"><option>Tỷ</option><option>Triệu</option><option>VND</option></select></label></div>
                    <label class="text-xs font-medium sm:col-span-2">Mô tả<textarea wire:model="changeForm.description" rows="3" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea></label><label class="text-xs font-medium sm:col-span-2">Liên kết video<input type="url" wire:model="changeForm.video_link" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></label>
                    <label class="text-xs font-medium sm:col-span-2">Ảnh/video bổ sung<input type="file" wire:model="changeMedia" multiple accept="image/jpeg,image/png,image/webp,video/mp4" class="mt-1 block w-full text-sm"></label><label class="text-xs font-medium sm:col-span-2">Lý do đề xuất<textarea wire:model="changeReason" rows="2" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea>@error('changeReason')<span class="text-red-600">{{ $message }}</span>@enderror</label>
                </div>
                @foreach(['changeForm.title','changeForm.description','changeForm.legal_status','changeForm.area','changeForm.asking_price','changeForm.price_unit','changeForm.video_link','changeMedia.*','changeRequest'] as $field)@error($field)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @endforeach
                <div class="mt-4 flex gap-2"><button type="button" wire:click="submitChangeRequest" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white">Gửi duyệt</button><button type="button" wire:click="$set('showChangeRequest', false)" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold">Hủy</button></div>
            </section>
        </div>
    @endif
    @if($selectedListing && $showAccessRequest)
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/60 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="access-request-title">
            <section class="w-full max-w-lg rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-6">
                <h2 id="access-request-title" class="text-lg font-semibold text-[#0f3d2e]">{{ $accessPermission === 'document.view' ? 'Xin quyền xem giấy tờ gốc' : 'Xin quyền xem thông tin chủ nhà' }}</h2>
                <p class="mb-4 mt-1 text-xs text-slate-600">Sản phẩm {{ $selectedListing->code ?: 'SP-'.$selectedListing->id }}. Admin duyệt từng yêu cầu; quyền chỉ có hiệu lực trong thời hạn bạn chọn và mọi lần xem đều được ghi lại.</p>
                <div class="space-y-3">
                    <label class="block text-sm font-medium">Mục đích sử dụng<select wire:model="accessForm.purpose" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@foreach(\App\Services\NovaAccessService::PURPOSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                    <label class="block text-sm font-medium">Thời hạn xem<select wire:model="accessForm.duration" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@foreach($accessPermission === 'document.view' ? \App\Services\NovaAccessService::DOCUMENT_DURATIONS : \App\Services\NovaAccessService::DURATIONS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                    <label class="block text-sm font-medium">Lý do cụ thể<textarea wire:model="accessForm.reason" rows="3" maxlength="1000" placeholder="Ví dụ: khách Nguyễn A hẹn xem nhà chiều mai, cần xác nhận lịch với chủ nhà" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                    @foreach(['accessForm.purpose','accessForm.duration','accessForm.reason'] as $field)@error($field)<p class="text-xs text-red-600">{{ $message }}</p>@enderror @endforeach
                </div>
                <div class="mt-4 flex gap-2"><button type="button" wire:click="submitAccessRequest" wire:loading.attr="disabled" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">Gửi yêu cầu</button><button type="button" wire:click="$set('showAccessRequest', false)" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold">Hủy</button></div>
            </section>
        </div>
    @endif
</div>
