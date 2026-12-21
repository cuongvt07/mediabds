<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4">
    @if($successMessage)<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#0f3d2e]">{{ $successMessage }}</div>@endif

    <div class="flex justify-end">
        <a href="{{ route('nova.customers') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-[#0f3d2e] px-3 text-[12px] font-semibold text-[#0f3d2e] hover:bg-emerald-50">Quản lý khách hàng</a>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 sm:grid-cols-[1fr_auto]">
            <label><span class="sr-only">Tìm khách hàng</span><input type="search" wire:model.live.debounce.300ms="search" placeholder="Tìm theo tên hoặc mã khách hàng" class="min-h-11 w-full appearance-none rounded-xl border border-slate-300 bg-white py-2 text-sm"></label>
            <select wire:model.live="status" aria-label="Lọc nhu cầu" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="active">Tất cả nhu cầu đang hoạt động</option><option value="needs_match">Chưa có gợi ý đang chờ</option></select>
        </div>
        @if($propertyTypes->isNotEmpty())<div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Lọc theo loại bất động sản"><button type="button" wire:click="$set('typeFilter', '')" aria-pressed="{{ $typeFilter === '' ? 'true' : 'false' }}" class="min-h-10 rounded-full border px-4 text-[12px] font-semibold {{ $typeFilter === '' ? 'border-[#0f3d2e] bg-[#0f3d2e] text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">Tất cả</button>@foreach($propertyTypes as $type)<button type="button" wire:click="$set('typeFilter', @js($type))" aria-pressed="{{ $typeFilter === $type ? 'true' : 'false' }}" class="min-h-10 rounded-full border px-4 text-[12px] font-semibold {{ $typeFilter === $type ? 'border-[#0f3d2e] bg-[#0f3d2e] text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">{{ $type }}</button>@endforeach</div>@endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-[#0f3d2e]">Nhu cầu trong phạm vi được giao</h3><p class="mt-1 text-xs text-slate-500">Nhóm trưởng chỉ xem khách của nhân viên trực thuộc đúng nhánh đang hiệu lực.</p></div>
        @if($needs->isEmpty())
            <div class="px-6 py-14 text-center"><div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-emerald-50 text-[#0f3d2e]"><x-nova-icon name="icon-ghep-khach" class="h-6 w-6"/></div><p class="mt-3 font-medium text-slate-700">Chưa có nhu cầu phù hợp bộ lọc</p><p class="mt-1 text-sm text-slate-500">Tạo hoặc cập nhật nhu cầu trong CRM để bắt đầu tìm sản phẩm.</p><a href="{{ route('nova.customers') }}" class="mt-4 inline-flex min-h-11 items-center rounded-lg border border-emerald-800 px-4 py-2 text-sm font-semibold text-[#0f3d2e]">Mở CRM</a></div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($needs as $need)
                    <article class="grid gap-4 p-5 lg:grid-cols-[1fr_auto] lg:items-center">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-slate-800">{{ $need->customer->name }}</h4><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-[#0f3d2e]">{{ $need->customer->code }}</span><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $need->transaction_type === 'sale' ? 'Mua' : 'Thuê' }}</span><span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">{{ $need->suggested_count }} gợi ý chờ duyệt</span></div>
                            <p class="mt-2 text-sm text-slate-600">{{ collect([$need->ward_name, $need->district_name, $need->province_name])->filter()->join(', ') ?: 'Chưa chọn khu vực' }} <span class="px-1 text-slate-300">·</span> {{ $need->property_type ?: 'Chưa chọn loại BĐS' }}</p>
                            <p class="mt-1 text-sm text-slate-600">Ngân sách {{ $need->budget_from || $need->budget_to ? number_format((float) $need->budget_from, 0, ',', '.') . ' – ' . number_format((float) $need->budget_to, 0, ',', '.') . ' đ' : 'chưa xác định' }} <span class="px-1 text-slate-300">·</span> Diện tích {{ $need->area_from || $need->area_to ? number_format((float) $need->area_from, 1, ',', '.') . ' – ' . number_format((float) $need->area_to, 1, ',', '.') . ' m²' : 'chưa xác định' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2"><button wire:click="generateMatches({{ $need->id }})" wire:loading.attr="disabled" class="min-h-11 rounded-lg bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Tìm sản phẩm phù hợp</button><button wire:click="showMatches({{ $need->id }})" class="min-h-11 rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Xem đề xuất</button></div>
                    </article>
                @endforeach
            </div>
            <div class="border-t border-slate-100 p-4">{{ $needs->links() }}</div>
        @endif
    </section>

    @if($selectedNeed)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center"><div><p class="text-xs font-semibold uppercase tracking-wide text-[#C9A227]">{{ $selectedNeed->customer->code }} · {{ $selectedNeed->transaction_type === 'sale' ? 'Nhu cầu mua' : 'Nhu cầu thuê' }}</p><h3 class="mt-1 font-semibold text-[#0f3d2e]">Đề xuất cho {{ $selectedNeed->customer->name }}</h3><p class="mt-1 text-xs text-slate-500">Điểm phù hợp phản ánh các tiêu chí ghi nhận; nhân viên cần kiểm tra trước khi giới thiệu.</p><p class="mt-1 text-xs text-slate-600">{{ $selectedNeed->property_type ?: 'Chưa chọn loại BĐS' }} · Ngân sách {{ $selectedNeed->budget_from || $selectedNeed->budget_to ? number_format((float) $selectedNeed->budget_from, 0, ',', '.') . ' – ' . number_format((float) $selectedNeed->budget_to, 0, ',', '.') . ' đ' : 'chưa xác định' }} · <a href="{{ route('nova.customers') }}" class="font-semibold text-[#0f3d2e] underline">Mở hồ sơ khách</a></p></div><button wire:click="$set('selectedNeedId', null)" class="min-h-11 self-start rounded-lg px-3 text-sm text-slate-500 hover:bg-slate-50">Ẩn đề xuất</button></div>
            @if($matches->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-slate-500">Chưa có đề xuất khả dụng. Chạy ghép để tìm trong kho NOVA đã duyệt.</div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($matches as $match)
                        <article class="grid gap-4 p-5 lg:grid-cols-[1fr_auto] lg:items-center">
                            <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-slate-900">{{ $match->listing->title }}</h4><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#0f3d2e]">{{ $match->score }}% phù hợp</span><span class="rounded-full px-2.5 py-1 text-xs {{ in_array($match->status, ['confirmed', 'introduced'], true) ? 'bg-emerald-50 text-emerald-800' : ($match->status === 'suggested' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600') }}">{{ ['suggested' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'introduced' => 'Đã giới thiệu', 'dismissed' => 'Đã loại', 'stale' => 'Cần cập nhật'][$match->status] ?? $match->status }}</span></div>
                                <p class="mt-1 text-sm text-slate-600">{{ $match->listing->code ?: 'SP-' . $match->listing->id }} · {{ collect([$match->listing->ward_name, $match->listing->district_name, $match->listing->province_name])->filter()->join(', ') }} · {{ $match->listing->property_type }} · {{ number_format((float) $match->listing->area, 1, ',', '.') }} m²</p>
                                @if($approvedPrice = $match->listing->novaValuations->first())<p class="mt-1 text-sm font-semibold text-[#0f3d2e]">Giá cuối đã duyệt: {{ number_format((float) $approvedPrice->amount, 0, ',', '.') }} đ</p>@endif
                                <p class="mt-1 text-xs text-slate-500">{{ $match->listing->type === 'rent' || $match->listing->type === 'Cho thuê' ? 'Cho thuê' : 'Cần bán' }} · Chỉ hiện thông tin sản phẩm đã được duyệt; không hiển thị liên hệ chủ nhà, địa chỉ chính xác hoặc hồ sơ pháp lý.</p>
                                <div class="mt-3 flex flex-wrap gap-2">@foreach(($match->criteria ?? []) as $criterion)<span class="rounded-full px-2.5 py-1 text-[11px] {{ !($criterion['applicable'] ?? true) ? 'bg-slate-100 text-slate-500' : ($criterion['matched'] ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800') }}">{{ !($criterion['applicable'] ?? true) ? 'Chưa nhập' : ($criterion['matched'] ? '✓ Đạt' : '△ Chưa đạt') }} · {{ $criterion['label'] }}</span>@endforeach</div>
                                <x-nova.match-fit :need="$selectedNeed" :match="$match" />
                            </div>
                            @if($match->status === 'suggested')<div class="flex flex-wrap gap-2"><button wire:click="reviewMatch({{ $match->id }}, 'confirmed')" class="min-h-11 rounded-lg bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Xác nhận phù hợp</button><button wire:click="reviewMatch({{ $match->id }}, 'dismissed')" class="min-h-11 rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700">Loại đề xuất</button></div>@elseif($match->status === 'confirmed')<button wire:click="markIntroduced({{ $match->id }})" class="min-h-11 rounded-lg border border-[#C9A227] bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-950">Ghi nhận đã giới thiệu</button>@endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
