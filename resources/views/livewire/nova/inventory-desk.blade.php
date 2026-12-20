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
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex sm:items-center sm:justify-between sm:p-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#C9A227]">Kho sản phẩm NOVA</p>
            <h2 class="mt-1 text-lg font-semibold text-[#0f3d2e]">Bất động sản đã duyệt</h2>
            <p class="mt-1 text-xs text-slate-500">Sản phẩm đã xác minh, được Admin duyệt và có giá cuối; thông tin chủ nhà, địa chỉ chính xác và pháp lý nằm trong hồ sơ nguồn.</p>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2 sm:mt-0 sm:ml-5 sm:shrink-0">
            <span class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-[#0f3d2e]"><span class="font-semibold">{{ $listings->total() }}</span> sản phẩm phù hợp</span>
            <a href="{{ route('nova.marketing') }}" class="inline-flex min-h-11 items-center rounded-xl border border-[#0f3d2e] px-4 py-2 text-sm font-semibold text-[#0f3d2e]">Giỏ marketing</a>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
            <label class="sm:col-span-2 xl:col-span-2"><span class="sr-only">Tìm sản phẩm</span><input type="search" wire:model.live.debounce.350ms="search" placeholder="Tìm mã, tên, khu vực" class="w-full rounded-xl border-slate-300 text-sm"></label>
            <select wire:model.live="propertyType" aria-label="Loại bất động sản" class="rounded-xl border-slate-300 text-sm"><option value="">Tất cả loại hình</option>@foreach(['Đất nền', 'Nhà phố', 'Căn hộ', 'Biệt thự', 'Mặt bằng'] as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select>
            <select wire:model.live="transactionType" aria-label="Nhu cầu giao dịch" class="rounded-xl border-slate-300 text-sm"><option value="">Mua và thuê</option><option value="sale">Cần bán</option><option value="rent">Cho thuê</option></select>
            <select wire:model.live="province" aria-label="Tỉnh thành" class="rounded-xl border-slate-300 text-sm"><option value="">Tất cả khu vực</option>@foreach($provinces as $name)<option value="{{ $name }}">{{ $name }}</option>@endforeach</select>
            <select wire:model.live="availability" aria-label="Trạng thái khai thác" class="rounded-xl border-slate-300 text-sm"><option value="active">Đang khai thác</option><option value="sold">Đã giao dịch</option><option value="all">Tất cả trạng thái</option></select>
            <label><span class="sr-only">Giá tối thiểu (VND)</span><input type="number" min="0" wire:model.live.debounce.400ms="minPrice" placeholder="Giá từ (VND)" class="w-full rounded-xl border-slate-300 text-sm"></label>
            <label><span class="sr-only">Giá tối đa (VND)</span><input type="number" min="0" wire:model.live.debounce.400ms="maxPrice" placeholder="Giá đến (VND)" class="w-full rounded-xl border-slate-300 text-sm"></label>
            <button type="button" wire:click="clearFilters" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Xóa bộ lọc</button>
        </div>
    </section>

    @if($listings->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-[#0f3d2e]"><x-nova-icon name="icon-kho-bds" class="h-7 w-7"/></div>
            <h3 class="mt-4 font-semibold text-slate-900">Chưa có sản phẩm phù hợp</h3>
            <p class="mt-1 text-sm text-slate-500">Kho chỉ nhận sản phẩm đã xác minh, được duyệt và có giá cuối đã phê duyệt.</p>
        </section>
    @else
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($listings as $listing)
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    @if($listing->nova_preview_image)
                        <img src="{{ $listing->nova_preview_image }}" alt="{{ $listing->title }}" loading="lazy" class="h-48 w-full bg-slate-100 object-cover">
                    @else
                        <div class="grid h-40 place-items-center bg-gradient-to-br from-emerald-50 to-slate-100 text-[#0f3d2e]"><x-nova-icon name="icon-kho-bds" class="h-12 w-12 opacity-50"/><span class="sr-only">Chưa có ảnh sản phẩm</span></div>
                    @endif
                    <div class="space-y-3 p-4 sm:p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-[#0f3d2e]">{{ $listing->type === 'rent' || $listing->type === 'Cho thuê' ? 'Cho thuê' : 'Cần bán' }}</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $listing->property_type }}</span>
                            @if($listing->is_sold)<span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">Đã giao dịch</span>@endif
                        </div>
                        <div><h3 class="line-clamp-2 min-h-12 font-semibold leading-6 text-slate-900">{{ $listing->title }}</h3><p class="mt-1 text-xs text-slate-500">{{ $listing->code ?: 'SP-'.$listing->id }}</p></div>
                        <p class="text-sm text-slate-600">{{ collect([$listing->ward_name, $listing->district_name, $listing->province_name])->filter()->join(', ') }}</p>
                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500"><span>{{ number_format((float) $listing->area, 1, ',', '.') }} m² đất</span>@if($listing->front_width)<span>Ngang {{ number_format((float) $listing->front_width, 1, ',', '.') }} m</span>@endif@if($listing->bedrooms)<span>{{ $listing->bedrooms }} phòng ngủ</span>@endif</div>
                        <div class="flex items-end justify-between gap-3 border-t border-slate-100 pt-3"><div><p class="text-[11px] text-slate-500">Giá cuối đã duyệt</p><p class="mt-0.5 text-lg font-bold text-[#0f3d2e]">{{ number_format((float) $listing->nova_approved_price, 0, ',', '.') }} đ</p></div><button type="button" wire:click="showListing({{ $listing->id }})" class="shrink-0 rounded-xl border border-[#0f3d2e] px-3 py-2 text-xs font-semibold text-[#0f3d2e] hover:bg-emerald-50">Chi tiết</button></div>
                    </div>
                </article>
            @endforeach
        </section>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">{{ $listings->links() }}</div>
    @endif

    @if($selectedListing)
        <div class="fixed inset-0 z-40 flex items-end justify-center overflow-y-auto bg-slate-950/60 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="inventory-detail-title">
            <section class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-slate-100 bg-white/95 p-4 backdrop-blur sm:p-6"><div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">{{ $selectedListing->code ?: 'SP-'.$selectedListing->id }}</p><h2 id="inventory-detail-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">{{ $selectedListing->title }}</h2></div><button type="button" wire:click="closeListing" aria-label="Đóng chi tiết" class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-2xl text-slate-500 hover:bg-slate-100">&times;</button></header>
                <div class="space-y-6 p-4 sm:p-6">
                    @if($selectedImages->isNotEmpty())<div class="grid gap-3 sm:grid-cols-2">@foreach($selectedImages as $image)<img src="{{ $image }}" alt="Ảnh {{ $selectedListing->title }} {{ $loop->iteration }}" loading="lazy" class="max-h-80 w-full rounded-xl bg-slate-100 object-cover">@endforeach</div>@endif
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"><div class="rounded-xl bg-emerald-50 p-4"><p class="text-xs text-slate-600">Giá cuối đã duyệt</p><p class="mt-1 text-xl font-bold text-[#0f3d2e]">{{ number_format((float) $selectedListing->nova_approved_price, 0, ',', '.') }} đ</p></div><div class="rounded-xl bg-slate-50 p-4"><p class="text-xs text-slate-500">Khu vực</p><p class="mt-1 font-medium text-slate-800">{{ collect([$selectedListing->ward_name, $selectedListing->district_name, $selectedListing->province_name])->filter()->join(', ') }}</p></div><div class="rounded-xl bg-slate-50 p-4"><p class="text-xs text-slate-500">Loại hình · diện tích đất</p><p class="mt-1 font-medium text-slate-800">{{ $selectedListing->property_type }}{{ $selectedListing->novaWorkflow?->land_type ? ' · '.$selectedListing->novaWorkflow->land_type : '' }} · {{ number_format((float) $selectedListing->area, 1, ',', '.') }} m²</p></div>@if($selectedListing->novaWorkflow?->construction_area)<div class="rounded-xl bg-slate-50 p-4"><p class="text-xs text-slate-500">Diện tích xây dựng</p><p class="mt-1 font-medium text-slate-800">{{ number_format((float) $selectedListing->novaWorkflow->construction_area, 1, ',', '.') }} m²</p></div>@endif@if($selectedListing->novaWorkflow?->usable_area)<div class="rounded-xl bg-slate-50 p-4"><p class="text-xs text-slate-500">Tổng diện tích sử dụng</p><p class="mt-1 font-medium text-slate-800">{{ number_format((float) $selectedListing->novaWorkflow->usable_area, 1, ',', '.') }} m²</p></div>@endif@if($selectedListing->front_width)<div class="rounded-xl bg-slate-50 p-4"><p class="text-xs text-slate-500">Ngang mặt tiền</p><p class="mt-1 font-medium text-slate-800">{{ number_format((float) $selectedListing->front_width, 1, ',', '.') }} m</p></div>@endif</div>
                    @if($selectedListing->description)<section><h3 class="font-semibold text-slate-800">Mô tả</h3><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $selectedListing->description }}</p></section>@endif
                    @php($pendingForListing = \App\Models\NovaListingChangeRequest::query()->where('listing_id', $selectedListing->id)->where('status', 'pending')->exists())
                    @if($canProposeChange)
                        @if(! $pendingForListing)<button type="button" wire:click="openChangeRequest" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white">Đề xuất chỉnh sửa</button>@else<p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Đề xuất chỉnh sửa đang chờ Admin duyệt.</p>@endif
                    @endif
                    @if($changeError)<p class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $changeError }}</p>@endif
                    @if($contactAccess)
                        @php($ownerContactState = $contactAccess['state'])
                        <section class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4" aria-labelledby="owner-contact-title">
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
                </div>
            </section>
        </div>
    @endif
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
                <h2 id="access-request-title" class="text-lg font-semibold text-[#0f3d2e]">Xin quyền xem thông tin chủ nhà</h2>
                <p class="mb-4 mt-1 text-xs text-slate-600">Sản phẩm {{ $selectedListing->code ?: 'SP-'.$selectedListing->id }}. Admin duyệt từng yêu cầu; quyền chỉ có hiệu lực trong thời hạn bạn chọn và mọi lần xem đều được ghi lại.</p>
                <div class="space-y-3">
                    <label class="block text-sm font-medium">Mục đích sử dụng<select wire:model="accessForm.purpose" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@foreach(\App\Services\NovaAccessService::PURPOSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                    <label class="block text-sm font-medium">Thời hạn xem<select wire:model="accessForm.duration" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@foreach(\App\Services\NovaAccessService::DURATIONS as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                    <label class="block text-sm font-medium">Lý do cụ thể<textarea wire:model="accessForm.reason" rows="3" maxlength="1000" placeholder="Ví dụ: khách Nguyễn A hẹn xem nhà chiều mai, cần xác nhận lịch với chủ nhà" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                    @foreach(['accessForm.purpose','accessForm.duration','accessForm.reason'] as $field)@error($field)<p class="text-xs text-red-600">{{ $message }}</p>@enderror @endforeach
                </div>
                <div class="mt-4 flex gap-2"><button type="button" wire:click="submitAccessRequest" wire:loading.attr="disabled" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">Gửi yêu cầu</button><button type="button" wire:click="$set('showAccessRequest', false)" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold">Hủy</button></div>
            </section>
        </div>
    @endif
</div>
