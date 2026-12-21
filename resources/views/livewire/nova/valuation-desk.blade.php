<div class="space-y-6">
    @if($successMessage)
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ $successMessage }}</div>
    @endif

    <nav class="flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Các khu vực định giá">
        <button type="button" wire:click="selectTab('queue')" @class(['min-h-10 shrink-0 rounded-xl px-4 py-2 text-xs font-semibold transition', 'bg-[#0f3d2e] text-white' => $tab === 'queue', 'text-slate-600 hover:bg-emerald-50' => $tab !== 'queue'])>Hồ sơ định giá</button>
        <button type="button" wire:click="selectTab('references')" @class(['min-h-10 shrink-0 rounded-xl px-4 py-2 text-xs font-semibold transition', 'bg-[#0f3d2e] text-white' => $tab === 'references', 'text-slate-600 hover:bg-emerald-50' => $tab !== 'references'])>Sổ giá tham chiếu</button>
    </nav>

    @if($tab === 'references')
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 bg-[#f8fbf9] p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#C9A227]">A4 · Dữ liệu tham chiếu</p>
                <h2 class="mt-1 text-xl font-semibold text-[#0f3d2e]">Sổ giá tham chiếu</h2>
                <p class="mt-1 text-sm text-slate-600">Giá rao, giao dịch và bảng giá Nhà nước được lưu riêng. Dữ liệu mới cần người khác kiểm chứng trước khi dùng làm căn cứ.</p>
            </div>
            <button type="button" wire:click="openReferenceForm" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#174d3b]">+ Thêm tham chiếu</button>
        </div>
        <div class="grid gap-3 border-b border-slate-100 p-5 sm:grid-cols-2 sm:px-6">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="text-xs text-emerald-800">Đã kiểm chứng trong danh sách</p><p class="mt-1 text-2xl font-semibold text-[#0f3d2e]">{{ $verifiedReferenceCount }}</p></div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-xs text-amber-900">Chờ kiểm chứng trong phạm vi</p><p class="mt-1 text-2xl font-semibold text-amber-950">{{ $pendingReferenceCount }}</p></div>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($references as $reference)
                @php($referenceLabels = ['verified_transaction' => 'Giao dịch xác minh', 'government_rate' => 'Bảng giá Nhà nước', 'market_asking' => 'Giá rao thị trường'])
                <article class="p-5 sm:px-6">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-[#0f3d2e]">{{ $referenceLabels[$reference->reference_type] ?? $reference->reference_type }}</span>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $reference->verification_status === 'verified' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">{{ $reference->verification_status === 'verified' ? 'Đã kiểm chứng' : 'Chờ kiểm chứng' }}</span>
                                <span class="text-xs text-slate-500">Ghi nhận {{ $reference->observed_at?->format('d/m/Y') ?: '—' }}</span>
                            </div>
                            <h3 class="mt-2 font-semibold text-slate-900">{{ implode(', ', array_filter([$reference->street_name, $reference->ward_name, $reference->district_name, $reference->province_name])) }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $reference->property_type ?: 'Bất động sản' }} · {{ $reference->land_type ?: 'Chưa rõ loại đất' }} · Vị trí {{ $reference->position ?: '—' }}{{ $reference->is_corner_lot ? ' · Lô góc' : '' }} · {{ number_format((float) $reference->land_area, 2, ',', '.') }} m²{{ $reference->front_width ? ' · Mặt tiền ' . number_format((float) $reference->front_width, 2, ',', '.') . ' m' : '' }}</p>
                            @if($reference->construction_area || $reference->house_condition)
                                <p class="mt-1 text-xs text-slate-500">Xây dựng {{ $reference->construction_area ? number_format((float) $reference->construction_area, 2, ',', '.') . ' m²' : '—' }} · Hiện trạng {{ $reference->house_condition ?: '—' }}</p>
                            @endif
                            <p class="mt-2 text-xs text-slate-500">Nguồn: {{ $reference->source ?: '—' }}@if($reference->source_party) · Chủ thể nguồn: {{ $reference->source_party }}@endif · Người nhập: {{ $reference->createdBy?->name ?? '—' }}@if($reference->verifiedBy) · Kiểm chứng: {{ $reference->verifiedBy->name }}@endif</p>
                            @if(data_get($reference->evidence, 'url'))<a href="{{ data_get($reference->evidence, 'url') }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block break-all text-xs font-medium text-emerald-800 underline">Mở tài liệu chứng minh</a>@endif
                            @if($reference->notes)<p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">{{ $reference->notes }}</p>@endif
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 lg:min-w-56 lg:text-right">
                            <p class="text-xs text-slate-500">Tổng giá tham chiếu</p>
                            <p class="mt-1 text-lg font-bold text-[#0f3d2e]">{{ number_format((float) $reference->total_price, 0, ',', '.') }} ₫</p>
                            <p class="mt-1 text-xs text-slate-600">{{ number_format((float) $reference->price_per_square_meter, 0, ',', '.') }} ₫/m²</p>
                            @if($reference->verification_status === 'unverified' && auth()->user()->hasNovaRole(['team_lead_expert', 'admin']) && (int) $reference->created_by_user_id !== (int) auth()->id())
                                <button type="button" wire:click="beginReferenceVerification({{ $reference->id }})" class="mt-3 w-full rounded-lg border border-emerald-800 px-3 py-2 text-xs font-semibold text-[#0f3d2e] hover:bg-emerald-50">Kiểm chứng độc lập</button>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="px-6 py-10 text-center text-sm text-slate-500">Chưa có dữ liệu tham chiếu trong phạm vi của bạn.</div>
            @endforelse
        </div>
    </section>
    @endif

    @if($showReferenceForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="reference-title">
            <form wire:submit="saveReference" class="w-full max-w-3xl space-y-5 rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-6">
                <div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Nguồn dữ liệu có xuất xứ</p><h2 id="reference-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Thêm giá tham chiếu</h2><p class="mt-2 text-sm text-slate-600">Giá tham chiếu sẽ ở trạng thái chờ kiểm chứng. Đây không phải giá cuối được duyệt.</p></div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="block sm:col-span-2 lg:col-span-1"><span class="nova-label">Loại tham chiếu *</span><select wire:model="referenceForm.reference_type" class="nova-field"><option value="verified_transaction">Giao dịch xác minh</option><option value="market_asking">Giá rao thị trường</option><option value="government_rate">Bảng giá Nhà nước</option></select>@error('referenceForm.reference_type')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Tỉnh / thành *</span><input wire:model="referenceForm.province_name" class="nova-field">@error('referenceForm.province_name')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Quận / huyện *</span><input wire:model="referenceForm.district_name" class="nova-field">@error('referenceForm.district_name')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Phường / xã *</span><input wire:model="referenceForm.ward_name" class="nova-field">@error('referenceForm.ward_name')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Đường</span><input wire:model="referenceForm.street_name" class="nova-field">@error('referenceForm.street_name')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Đoạn đường / hẻm</span><input wire:model="referenceForm.street_segment" class="nova-field">@error('referenceForm.street_segment')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Loại bất động sản *</span><select wire:model="referenceForm.property_type" class="nova-field"><option>Nhà phố</option><option>Đất nền</option><option>Căn hộ</option><option>Nhà riêng</option><option>Biệt thự</option><option>Khác</option></select>@error('referenceForm.property_type')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Loại đất</span><input wire:model="referenceForm.land_type" class="nova-field" placeholder="Thổ cư, đất ở...">@error('referenceForm.land_type')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Vị trí (1–4)</span><select wire:model="referenceForm.position" class="nova-field"><option value="">Chưa xác định</option><option value="1">Vị trí 1</option><option value="2">Vị trí 2</option><option value="3">Vị trí 3</option><option value="4">Vị trí 4</option></select>@error('referenceForm.position')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="flex items-center gap-2 self-end rounded-xl border border-slate-200 px-3 py-3 text-sm"><input type="checkbox" wire:model="referenceForm.is_corner_lot" class="rounded border-slate-300 text-emerald-800"> Lô góc</label>
                    <label class="block"><span class="nova-label">Diện tích đất (m²) *</span><input type="number" min="0.01" step="0.01" wire:model="referenceForm.land_area" class="nova-field">@error('referenceForm.land_area')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Mặt tiền (m)</span><input type="number" min="0" step="0.01" wire:model="referenceForm.front_width" class="nova-field">@error('referenceForm.front_width')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Diện tích xây dựng (m²)</span><input type="number" min="0" step="0.01" wire:model="referenceForm.construction_area" class="nova-field">@error('referenceForm.construction_area')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Hiện trạng nhà</span><input wire:model="referenceForm.house_condition" class="nova-field" placeholder="Mới, cần sửa...">@error('referenceForm.house_condition')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Tổng giá (VND) *</span><input type="number" min="1" step="1" wire:model="referenceForm.total_price" class="nova-field">@error('referenceForm.total_price')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Ngày quan sát *</span><input type="date" max="{{ now()->toDateString() }}" wire:model="referenceForm.observed_at" class="nova-field">@error('referenceForm.observed_at')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Nguồn *</span><input wire:model="referenceForm.source" class="nova-field" placeholder="Tên hồ sơ, đơn vị, mã tin...">@error('referenceForm.source')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block"><span class="nova-label">Cá nhân / tổ chức cung cấp @if(($referenceForm['reference_type'] ?? '') === 'verified_transaction')*@endif</span><input wire:model="referenceForm.source_party" class="nova-field" placeholder="Nguồn độc lập của giao dịch">@error('referenceForm.source_party')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block sm:col-span-2"><span class="nova-label">Liên kết tài liệu chứng minh</span><input type="url" wire:model="referenceForm.evidence_url" class="nova-field" placeholder="https://...">@error('referenceForm.evidence_url')<small class="nova-error">{{ $message }}</small>@enderror</label>
                    <label class="block sm:col-span-2 lg:col-span-3"><span class="nova-label">Ghi chú / căn cứ so sánh</span><textarea rows="2" wire:model="referenceForm.notes" class="nova-field"></textarea>@error('referenceForm.notes')<small class="nova-error">{{ $message }}</small>@enderror</label>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"><button type="button" wire:click="$set('showReferenceForm', false)" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Hủy</button><button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Lưu chờ kiểm chứng</button></div>
            </form>
        </div>
    @endif

    @if($verifyingReferenceId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/50 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="reference-review-title">
            <div class="w-full max-w-lg space-y-4 rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-6">
                <div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Rà soát độc lập</p><h2 id="reference-review-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Kiểm chứng dữ liệu giá</h2><p class="mt-2 text-sm text-slate-600">Xác nhận nguồn và dữ liệu so sánh đã được đối chiếu. Hành động sẽ lưu người kiểm chứng và lý do.</p></div>
                <label class="block"><span class="mb-1.5 block text-sm font-medium">Căn cứ kiểm chứng <b class="text-red-600">*</b></span><textarea rows="4" wire:model="referenceReviewReason" class="nova-field" placeholder="Ghi cách đối chiếu nguồn, thời điểm và thông tin bất động sản"></textarea>@error('referenceReviewReason')<small class="nova-error">{{ $message }}</small>@enderror</label>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"><button type="button" wire:click="$set('verifyingReferenceId', null)" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Để sau</button><button type="button" wire:click="verifyReference" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white">Xác nhận kiểm chứng</button></div>
            </div>
        </div>
    @endif

    @if($tab === 'queue')
    <section class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#C9A227]">Chuyên gia · Trưởng phòng CG · Admin</p>
            <h2 class="mt-1 text-2xl font-semibold text-[#0f3d2e]">Định giá sản phẩm</h2>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Đề xuất chuyên gia cần căn cứ và người khác duyệt. Giá chào vẫn được lưu riêng; giá cuối đã duyệt chưa tự đưa sản phẩm vào kho.</p>
        </div>
        <a href="{{ route('nova.listings') }}" class="inline-flex items-center gap-2 self-start rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-[#0f3d2e] hover:bg-emerald-50">Xem nguồn hàng</a>
    </section>

    <section class="grid gap-3 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Hồ sơ đã xác minh, chờ giá</p><p class="mt-2 text-3xl font-semibold text-[#0f3d2e]">{{ $workflows->count() }}</p></div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm"><p class="text-sm text-amber-900">Đề xuất chờ duyệt trong phạm vi</p><p class="mt-2 text-3xl font-semibold text-amber-950">{{ $proposalCount }}</p></div>
    </section>

    @if($workflows->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-[#0f3d2e]"><x-nova-icon name="icon-dinh-gia" class="h-7 w-7"/></div>
            <h3 class="mt-4 font-semibold text-slate-900">Chưa có hồ sơ chờ định giá</h3>
            <p class="mt-1 text-sm text-slate-500">Hồ sơ xuất hiện sau khi chuyên gia xác minh sản phẩm.</p>
        </section>
    @else
        <section class="space-y-4" aria-label="Hồ sơ chờ định giá">
            @foreach($workflows as $workflow)
                @php($listing = $workflow->listing)
                @php($history = $valuationsByListing->get($workflow->listing_id, collect()))
                @php($comparables = $comparablesByListing->get((int) $workflow->listing_id, collect()))
                @php($finalPrice = $history->first(fn ($item) => $item->valuation_type === 'approved_final' && $item->status === 'approved'))
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-slate-100 bg-[#f8fbf9] p-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div>
                            <p class="text-xs font-semibold text-[#C9A227]">{{ $listing->code }} · Xác minh {{ $workflow->verified_at?->format('d/m/Y H:i') }}</p>
                            <h3 class="mt-1 text-lg font-semibold text-[#0f3d2e]">{{ $listing->title }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ implode(', ', array_filter([$workflow->precise_address, ...array_filter([$listing->ward_name, $listing->district_name, $listing->province_name], fn ($part) => $part && ! str_contains(mb_strtolower((string) $workflow->precise_address), mb_strtolower($part)))])) }}</p>
                        </div>
                        <div class="rounded-xl border border-emerald-900/10 bg-white px-4 py-3 sm:min-w-48 sm:text-right">
                            <p class="text-xs text-slate-500">Giá chào ban đầu</p>
                            <p class="mt-1 text-lg font-bold text-[#0f3d2e]">{{ number_format((float) $listing->price, 2, ',', '.') }} {{ $listing->price_unit }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">Không bị ghi đè khi duyệt giá cuối</p>
                        </div>
                    </div>

                    <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-[1fr_1.1fr]">
                        <div class="space-y-4">
                            <div><h4 class="text-sm font-semibold text-slate-900">Thông tin phục vụ định giá</h4>
                                <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                                    <div><dt class="text-xs text-slate-500">Loại bất động sản</dt><dd class="mt-1 font-medium text-slate-800">{{ $listing->property_type ?: '—' }}</dd></div>
                                    <div><dt class="text-xs text-slate-500">Loại đất</dt><dd class="mt-1 font-medium text-slate-800">{{ $workflow->land_type ?: '—' }}</dd></div>
                                    <div><dt class="text-xs text-slate-500">Diện tích đất</dt><dd class="mt-1 font-medium text-slate-800">{{ $listing->area ? number_format((float) $listing->area, 2, ',', '.') . ' m²' : '—' }}</dd></div>
                                    <div><dt class="text-xs text-slate-500">Mặt tiền / đường</dt><dd class="mt-1 font-medium text-slate-800">{{ $listing->front_width ?: '—' }} m / {{ $listing->road_width ?: '—' }} m</dd></div>
                                    <div><dt class="text-xs text-slate-500">Xây dựng / sử dụng</dt><dd class="mt-1 font-medium text-slate-800">{{ $workflow->construction_area ?: '—' }} / {{ $workflow->usable_area ?: '—' }} m²</dd></div>
                                    <div><dt class="text-xs text-slate-500">Tầng / pháp lý</dt><dd class="mt-1 font-medium text-slate-800">{{ $listing->floors ?: '—' }} tầng · {{ $workflow->legal_status ?: '—' }}</dd></div>
                                </dl>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
                                <p><span class="font-semibold">Người lấy nguồn:</span> {{ $workflow->sourceUser?->name ?? '—' }}</p>
                                <p class="mt-1"><span class="font-semibold">Người nhập:</span> {{ $workflow->enteredBy?->name ?? '—' }} · <span class="font-semibold">Người phụ trách:</span> {{ $workflow->owner?->name ?? '—' }}</p>
                            </div>
                            <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2"><h4 class="text-sm font-semibold text-indigo-950">Tham chiếu phù hợp đã kiểm chứng</h4><span class="text-[11px] text-indigo-800">Cùng tỉnh, quận/huyện, loại hình · diện tích ±30%</span></div>
                                @if($comparables->isEmpty())
                                    <p class="mt-2 text-xs leading-5 text-indigo-900/75">Chưa có tham chiếu thỏa tiêu chí khu vực, loại hình và diện tích. Hệ thống không tự suy ra giá khi thiếu dữ liệu.</p>
                                @else
                                    <div class="mt-3 space-y-2">
                                        @foreach($comparables as $comparable)
                                            @php($referenceTypeLabel = ['verified_transaction' => 'Giao dịch xác minh', 'government_rate' => 'Bảng giá Nhà nước', 'market_asking' => 'Giá rao thị trường'][$comparable->reference_type] ?? $comparable->reference_type)
                                            <div class="rounded-lg border border-indigo-100 bg-white p-3">
                                                <div class="flex flex-wrap justify-between gap-1"><p class="text-xs font-semibold text-slate-800">{{ $referenceTypeLabel }} · {{ $comparable->observed_at?->format('d/m/Y') ?: '—' }}</p><p class="text-xs font-bold text-[#0f3d2e]">{{ number_format((float) $comparable->price_per_square_meter, 0, ',', '.') }} ₫/m²</p></div>
                                                <p class="mt-1 text-xs text-slate-600">{{ implode(', ', array_filter([$comparable->street_name, $comparable->ward_name, $comparable->district_name, $comparable->province_name])) }} · {{ number_format((float) $comparable->land_area, 2, ',', '.') }} m² · {{ $comparable->source }}</p>
                                                @if($comparable->source_party)<p class="mt-1 text-[11px] text-slate-500">Chủ thể nguồn: {{ $comparable->source_party }}</p>@endif
                                                <p class="mt-1 text-[11px] text-slate-500">Tổng giá {{ number_format((float) $comparable->total_price, 0, ',', '.') }} ₫ · kiểm chứng bởi {{ $comparable->verifiedBy?->name ?? '—' }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            @php($verifiedTransactions = $verifiedTransactionsByListing->get((int) $workflow->listing_id, collect()))
                            @php($independentComparables = $verifiedTransactions->filter(fn ($reference) => trim((string) $reference->source_party) !== '')->unique(fn ($reference) => mb_strtolower(trim($reference->source_party))) )
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                                <h4 class="text-sm font-semibold text-amber-950">Phương pháp so sánh · theo chuẩn thẩm định giá</h4>
                                <p class="mt-1 text-xs leading-5 text-amber-900">Cần ít nhất 3 tài sản so sánh từ các nguồn độc lập, kèm điều chỉnh có căn cứ cho khác biệt pháp lý, giao dịch và đặc điểm bất động sản. Hệ thống chưa tự tính giá từ trung vị thô.</p>
                                <div class="mt-3 flex flex-wrap items-center gap-2"><p class="text-xs text-amber-900">{{ $independentComparables->count() }} nguồn độc lập đủ thông tin · cần tối thiểu 3.</p><button type="button" wire:click="generateReferenceEstimate({{ $workflow->id }})" @disabled($independentComparables->count() < 3) class="rounded-lg border border-amber-800 px-3 py-2 text-xs font-semibold text-amber-950 hover:bg-amber-100 disabled:cursor-not-allowed disabled:opacity-50">Lập bảng điều chỉnh</button></div>
                                @error('estimate')<p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                            </div>
                            @if($finalPrice)
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="text-xs font-semibold text-emerald-800">GIÁ CUỐI ĐÃ DUYỆT</p><p class="mt-1 text-xl font-bold text-[#0f3d2e]">{{ number_format((float) $finalPrice->amount, 0, ',', '.') }} ₫</p><p class="mt-1 text-xs text-emerald-800">{{ $finalPrice->reviewedBy?->name }} · {{ $finalPrice->reviewed_at?->format('d/m/Y H:i') }}</p></div>
                            @endif
                            @if(auth()->user()->hasNovaRole(['expert', 'team_lead_expert', 'admin']))
                                <button type="button" wire:click="beginProposal({{ $workflow->id }})" class="inline-flex items-center gap-2 rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#174d3b]"><x-nova-icon name="icon-dinh-gia" class="h-4 w-4"/>Đề xuất giá có căn cứ</button>
                            @endif
                        </div>

                        <div>
                            <div class="flex items-center justify-between"><h4 class="text-sm font-semibold text-slate-900">Lịch sử giá</h4><span class="text-xs text-slate-500">Giá chào, đề xuất và giá cuối tách riêng</span></div>
                            <div class="mt-3 space-y-2">
                                @forelse($history as $valuation)
                                    @php($typeLabel = ['asking' => 'Giá chào', 'market_asking' => 'Giá rao tham khảo', 'verified_transaction' => 'Giao dịch xác minh', 'government_reference' => 'Bảng giá Nhà nước', 'ai_estimate' => 'Ước tính AI', 'comparison_estimate' => 'Ước tính phương pháp so sánh', 'expert_proposal' => 'Đề xuất chuyên gia', 'approved_final' => 'Giá cuối đã duyệt'][$valuation->valuation_type] ?? $valuation->valuation_type)
                                    @if(data_get($valuation->evidence, 'method') === 'comparison_adjustments_tt32_2024_tt42_2024') @php($typeLabel = 'Ước tính so sánh (TT32/TT42)') @endif
                                    @if(data_get($valuation->evidence, 'method') === 'median_verified_transaction_price_per_square_meter') @php($typeLabel = 'Ước tính trung vị cũ · không theo bảng điều chỉnh') @endif
                                    <div class="rounded-xl border {{ $valuation->valuation_type === 'approved_final' && $valuation->status === 'approved' ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-white' }} p-3.5">
                                        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-xs font-semibold text-slate-700">{{ $typeLabel }} <span class="font-normal text-slate-400">· {{ $valuation->status === 'proposed' ? 'Chờ duyệt' : ($valuation->status === 'rejected' ? 'Chưa duyệt' : ($valuation->status === 'approved' ? 'Đã duyệt' : 'Đã ghi nhận')) }}</span></p><p class="mt-1 text-base font-bold text-[#0f3d2e]">{{ number_format((float) $valuation->amount, 0, ',', '.') }} ₫</p></div><p class="text-[11px] text-slate-400">{{ $valuation->created_at?->format('d/m/Y H:i') }}</p></div>
                                        @if($valuation->source)<p class="mt-1 text-xs text-slate-500">Căn cứ: {{ $valuation->source }}</p>@endif
                                        @php($priceReferenceEvidence = data_get($valuation->evidence, 'price_references', []))
                                        @if(data_get($valuation->evidence, 'method') === 'comparison_adjustments_tt32_2024_tt42_2024')
                                            <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-950">
                                                @php($historyFactorLabels = ['legal_status' => 'Tình trạng pháp lý', 'transaction_conditions' => 'Điều kiện giao dịch', 'location' => 'Vị trí', 'land_type' => 'Mục đích / loại đất', 'land_area_shape' => 'Diện tích / hình thể', 'frontage_access' => 'Mặt tiền / tiếp cận đường', 'construction_condition' => 'Công trình / hiện trạng', 'other' => 'Yếu tố khác'])
                                                <p class="font-semibold">Ngày định giá {{ data_get($valuation->evidence, 'valuation_date') }} · {{ number_format((float) data_get($valuation->evidence, 'conclusion_unit_price_vnd_m2'), 0, ',', '.') }} ₫/m² · lệch lớn nhất {{ number_format((float) data_get($valuation->evidence, 'max_deviation_percent'), 2, ',', '.') }}%</p>
                                                <p class="mt-1">Kết luận: {{ data_get($valuation->evidence, 'conclusion_reason') }}</p>
                                                @foreach(data_get($valuation->evidence, 'comparables', []) as $indication)
                                                    <p class="mt-1">Mẫu #{{ $indication['reference_id'] }} · {{ $indication['source_party'] }} · giá chỉ dẫn {{ number_format((float) $indication['indicated_unit_price_vnd_m2'], 0, ',', '.') }} ₫/m² · lệch {{ number_format((float) $indication['deviation_from_mean_percent'], 2, ',', '.') }}% · trọng số {{ number_format((float) $indication['weight_percent'], 2, ',', '.') }}% · điều chỉnh gộp {{ number_format((float) $indication['gross_adjustment_vnd_m2'], 0, ',', '.') }} ₫/m²</p>
                                                    <details class="mt-1"><summary class="cursor-pointer font-semibold">Xem căn cứ và trình tự điều chỉnh mẫu #{{ $indication['reference_id'] }}</summary>
                                                        <p class="mt-1">Mức điều chỉnh thuần {{ number_format((float) $indication['net_adjustment_vnd_m2'], 0, ',', '.') }} ₫/m² · {{ $indication['adjustment_count'] }} lần điều chỉnh · Tương đồng: {{ $indication['comparability_reason'] }}</p>
                                                        @foreach($indication['adjustments'] as $factor => $adjustment)
                                                            <p class="mt-1">{{ $historyFactorLabels[$factor] ?? $factor }}: {{ number_format((float) $adjustment['absolute'], 2, ',', '.') }} ₫/m²; {{ number_format((float) $adjustment['percent'], 2, ',', '.') }}% · {{ $adjustment['rationale'] }}</p>
                                                        @endforeach
                                                        @foreach($indication['adjustment_sequence'] as $group => $sequence)
                                                            <p class="mt-1 font-medium">{{ $group === 'legal_transaction' ? 'Pháp lý/giao dịch' : 'Kinh tế/kỹ thuật' }}: {{ number_format((float) $sequence['before'], 0, ',', '.') }} → {{ number_format((float) $sequence['after'], 0, ',', '.') }} ₫/m² (điều chỉnh tiền {{ number_format((float) $sequence['absolute_adjustment'], 0, ',', '.') }} ₫/m² trước tỷ lệ)</p>
                                                        @endforeach
                                                    </details>
                                                @endforeach
                                                <p class="mt-1">Bản ghi tham khảo, chưa phải giá cuối được duyệt.</p>
                                            </div>
                                        @endif
                                        @if(count($priceReferenceEvidence))
                                            <div class="mt-2 rounded-lg bg-indigo-50 p-2.5 text-xs text-indigo-950"><p class="font-semibold">Tham chiếu đã chụp cùng đề xuất</p>@foreach($priceReferenceEvidence as $priceReference)<p class="mt-1">#{{ $priceReference['id'] }} · {{ $priceReference['source'] }} · {{ $priceReference['observed_at'] }} · {{ number_format((float) $priceReference['price_per_square_meter'], 0, ',', '.') }} ₫/m²</p>@endforeach</div>
                                        @endif
                                        @if($valuation->rationale)<p class="mt-1 text-xs leading-5 text-slate-600">{{ $valuation->rationale }}</p>@endif
                                        <p class="mt-1 text-[11px] text-slate-400">{{ $valuation->createdBy?->name ?? '—' }}@if($valuation->reviewedBy) · {{ $valuation->status === 'rejected' ? 'Chưa duyệt bởi ' : 'Duyệt bởi ' }}{{ $valuation->reviewedBy->name }}@endif</p>
                                        @if($valuation->valuation_type === 'expert_proposal' && $valuation->status === 'proposed' && auth()->user()->hasNovaRole(['team_lead_expert', 'admin']) && (int) $valuation->created_by_user_id !== (int) auth()->id())
                                            <button type="button" wire:click="beginDecision({{ $valuation->id }})" class="mt-3 rounded-lg border border-emerald-800 px-3 py-2 text-xs font-semibold text-[#0f3d2e] hover:bg-emerald-50">Rà soát đề xuất</button>
                                        @endif
                                    </div>
                                @empty
                                    <p class="rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-500">Chưa có lịch sử giá cho hồ sơ này.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
    @endif

    @if($showEstimateForm)
        @php($estimateWorkflow = $workflows->firstWhere('id', $estimateWorkflowId))
        @php($estimateCandidates = $verifiedTransactionsByListing->get((int) ($estimateWorkflow?->listing_id ?? 0), collect())->filter(fn ($reference) => trim((string) $reference->source_party) !== '')->unique(fn ($reference) => mb_strtolower(trim($reference->source_party)))->values())
        @php($factorLabels = ['legal_status' => 'Tình trạng pháp lý', 'transaction_conditions' => 'Điều kiện giao dịch', 'location' => 'Vị trí', 'land_type' => 'Mục đích / loại đất', 'land_area_shape' => 'Diện tích / hình thể', 'frontage_access' => 'Mặt tiền / tiếp cận đường', 'construction_condition' => 'Công trình / hiện trạng', 'other' => 'Yếu tố khác'])
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/60 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="estimate-title">
            <form wire:submit="submitReferenceEstimate" class="w-full max-w-6xl space-y-4 rounded-t-2xl bg-white p-4 shadow-2xl sm:rounded-2xl sm:p-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Thẩm định nội bộ · phương pháp so sánh</p><h2 id="estimate-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Bảng điều chỉnh tài sản so sánh</h2><p class="mt-1 text-sm text-slate-600">Nhập điều chỉnh có căn cứ cho từng yếu tố. Điều chỉnh pháp lý/giao dịch trước, tiếp đến kinh tế/kỹ thuật; trong mỗi nhóm nhập số tiền trước, tỷ lệ sau.</p></div><span class="shrink-0 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900">Tối thiểu 3 nguồn độc lập · kiểm soát lệch ≤15%</span></div>
                <div class="grid gap-3 sm:grid-cols-2"><label class="block"><span class="nova-label">Ngày thẩm định *</span><input type="date" max="{{ today()->toDateString() }}" wire:model="valuationDate" class="nova-field">@error('valuationDate')<small class="nova-error">{{ $message }}</small>@enderror</label><div class="rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-600">Chọn mẫu có giao dịch gần thời điểm và khu vực định giá. Số liệu mẫu đang so với {{ $estimateWorkflow?->listing?->code }} ({{ number_format((float) ($estimateWorkflow?->listing?->area ?? 0), 2, ',', '.') }} m²). Điều chỉnh dương cộng vào giá mẫu, điều chỉnh âm trừ khỏi giá mẫu để quy đổi về bất động sản cần định giá.</div></div>
                @error('estimate')<p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror
                @error('estimateReferenceIds')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <div class="max-h-[55vh] space-y-3 overflow-y-auto pr-1">
                    @foreach($estimateCandidates as $candidate)
                        @php($candidateId = (int) $candidate->id)
                        @php($candidateSelected = in_array($candidateId, array_map('intval', $estimateReferenceIds), true))
                        <details class="rounded-xl border {{ $candidateSelected ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200 bg-white' }}" @if($candidateSelected) open @endif>
                            <summary class="cursor-pointer list-none p-3"><div class="flex flex-wrap items-center gap-3"><input type="checkbox" wire:model.live="estimateReferenceIds" value="{{ $candidateId }}" class="rounded border-slate-300 text-emerald-800"><span class="min-w-0 flex-1"><span class="text-sm font-semibold text-slate-900">#{{ $candidateId }} · {{ $candidate->source_party }}</span><span class="mt-0.5 block text-xs text-slate-600">{{ $candidate->observed_at?->format('d/m/Y') }} · {{ number_format((float) $candidate->land_area, 2, ',', '.') }} m² · {{ number_format((float) $candidate->price_per_square_meter, 0, ',', '.') }} ₫/m² · {{ $candidate->source }}</span></span><span class="text-xs font-semibold text-[#0f3d2e]">{{ $candidateSelected ? 'Đã chọn' : 'Mở phân tích' }}</span></div></summary>
                            @if($candidateSelected)
                                <div class="space-y-3 border-t border-slate-200 p-3">
                                    <div class="max-w-xs"><label class="nova-label">Trọng số trong kết luận (%) *</label><input type="number" min="0.01" max="100" step="0.01" wire:model="estimateWeights.{{ $candidateId }}" class="nova-field">@error("estimateWeights.$candidateId")<small class="nova-error">{{ $message }}</small>@enderror</div>
                                    <label class="block"><span class="nova-label">Căn cứ chọn mẫu: tương đồng vị trí và gần thời điểm định giá *</span><textarea rows="2" wire:model="estimateComparabilityReasons.{{ $candidateId }}" class="nova-field" placeholder="Ghi đánh giá sự phù hợp của mẫu với bất động sản cần định giá"></textarea>@error("estimateComparabilityReasons.$candidateId")<small class="nova-error">{{ $message }}</small>@enderror</label>
                                    <p class="text-xs font-semibold text-slate-700">Điều chỉnh đơn giá so sánh (VND/m²)</p>
                                    <div class="space-y-2">
                                        @foreach($factorLabels as $factorKey => $factorLabel)
                                            <div class="grid gap-2 rounded-lg bg-slate-50 p-3 sm:grid-cols-[1fr_150px_130px_2fr] sm:items-end">
                                                <p class="text-xs font-semibold text-slate-700">{{ $factorLabel }}<span class="mt-1 block text-[10px] font-normal text-slate-500">{{ in_array($factorKey, ['legal_status', 'transaction_conditions'], true) ? 'Pháp lý / giao dịch' : 'Kinh tế / kỹ thuật' }}</span></p>
                                                <label class="text-[11px] text-slate-600">Điều chỉnh số tiền<input type="number" step="0.01" wire:model="estimateAdjustments.{{ $candidateId }}.{{ $factorKey }}.absolute" class="nova-field mt-1" placeholder="0"></label>
                                                <label class="text-[11px] text-slate-600">Điều chỉnh tỷ lệ %<input type="number" step="0.01" wire:model="estimateAdjustments.{{ $candidateId }}.{{ $factorKey }}.percent" class="nova-field mt-1" placeholder="0"></label>
                                                <label class="text-[11px] text-slate-600">Căn cứ thị trường / lý do<input wire:model="estimateAdjustments.{{ $candidateId }}.{{ $factorKey }}.rationale" class="nova-field mt-1" placeholder="Ghi chứng cứ hoặc lý do không điều chỉnh"></label>
                                                @error("estimateAdjustments.$candidateId.$factorKey.rationale")<small class="nova-error sm:col-span-4">{{ $message }}</small>@enderror
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </details>
                    @endforeach
                </div>
                @error('estimateWeights')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <label class="block"><span class="nova-label">Lý do chọn trọng số và kết luận giá *</span><textarea rows="3" wire:model="estimateConclusion" class="nova-field" placeholder="Đánh giá độ tin cậy nguồn, tổng điều chỉnh gộp/thuần, số lần và biên độ điều chỉnh để giải thích mức độ đại diện của từng tài sản..."></textarea>@error('estimateConclusion')<small class="nova-error">{{ $message }}</small>@enderror</label>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"><button type="button" wire:click="$set('showEstimateForm', false)" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Hủy</button><button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Tính và lưu kết quả so sánh</button></div>
            </form>
        </div>
    @endif

    @if($showProposalForm)
        @php($proposalWorkflow = $workflows->firstWhere('id', $selectedWorkflowId))
        @php($proposalComparables = $comparablesByListing->get((int) ($proposalWorkflow?->listing_id ?? 0), collect()))
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="proposal-title">
            <form wire:submit="submitProposal" class="w-full max-w-xl space-y-5 rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-6">
                <div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Giá đề xuất · chưa phải giá cuối</p><h2 id="proposal-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Gửi đề xuất định giá</h2><p class="mt-2 text-sm text-slate-600">Nhập căn cứ đã đối chiếu. Đề xuất phải được người khác có quyền duyệt.</p></div>
                <label class="block"><span class="mb-1.5 block text-sm font-medium">Mức giá đề xuất <b class="text-red-600">*</b></span><div class="flex gap-2"><input type="number" step="0.01" min="0.01" wire:model="amount" class="nova-field" placeholder="Ví dụ: 2,1"> <select wire:model="amountUnit" class="nova-field max-w-32"><option>Tỷ</option><option>Triệu</option><option>VND</option></select></div>@error('amount')<small class="nova-error">{{ $message }}</small>@enderror</label>
                <label class="block"><span class="mb-1.5 block text-sm font-medium">Lý do và căn cứ định giá <b class="text-red-600">*</b></span><textarea rows="4" wire:model="rationale" class="nova-field" placeholder="So sánh vị trí, hiện trạng, giá giao dịch/rao bán đã kiểm chứng..."></textarea>@error('rationale')<small class="nova-error">{{ $message }}</small>@enderror</label>
                <label class="block"><span class="mb-1.5 block text-sm font-medium">Nguồn tài liệu / tham chiếu</span><input wire:model="source" class="nova-field" placeholder="Mã tham chiếu, đường dẫn hoặc hồ sơ">@error('source')<small class="nova-error">{{ $message }}</small>@enderror</label>
                <fieldset class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4">
                    <legend class="px-1 text-sm font-semibold text-indigo-950">Đính kèm tham chiếu đã kiểm chứng</legend>
                    @if($proposalComparables->isEmpty())
                        <p class="text-xs leading-5 text-indigo-900/75">Không có dữ liệu đạt tiêu chí so sánh cho hồ sơ này. Có thể ghi nguồn khác ở ô trên.</p>
                    @else
                        <p class="mb-2 text-xs text-indigo-900/75">Chỉ chọn dữ liệu cùng tỉnh, quận/huyện, loại hình và diện tích trong khoảng ±30%. Tối đa 5 tham chiếu; mỗi tham chiếu được lưu thành bằng chứng của đề xuất.</p>
                        <div class="space-y-2">
                            @foreach($proposalComparables as $comparable)
                                <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-indigo-100 bg-white p-3 text-xs">
                                    <input type="checkbox" wire:model="selectedReferenceIds" value="{{ $comparable->id }}" class="mt-0.5 rounded border-slate-300 text-emerald-800">
                                    <span class="min-w-0"><span class="font-semibold text-slate-800">{{ $comparable->source }}</span><span class="mt-0.5 block text-slate-600">{{ $comparable->observed_at?->format('d/m/Y') }} · {{ number_format((float) $comparable->land_area, 2, ',', '.') }} m² · {{ number_format((float) $comparable->price_per_square_meter, 0, ',', '.') }} ₫/m²</span></span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('selectedReferenceIds')<small class="nova-error">{{ $message }}</small>@enderror
                </fieldset>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"><button type="button" wire:click="$set('showProposalForm', false)" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Để sau</button><button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">Gửi đề xuất</button></div>
            </form>
        </div>
    @endif

    @if($decisionProposalId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/50 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="decision-title">
            <div class="w-full max-w-lg space-y-4 rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-6">
                <div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Duyệt độc lập</p><h2 id="decision-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Rà soát giá đề xuất</h2><p class="mt-2 text-sm text-slate-600">Duyệt sẽ ghi một giá cuối mới, giữ nguyên giá chào và lưu người duyệt/lý do.</p></div>
                <label class="block"><span class="mb-1.5 block text-sm font-medium">Lý do rà soát <b class="text-red-600">*</b></span><textarea rows="4" wire:model="decisionReason" class="nova-field" placeholder="Ghi căn cứ phê duyệt hoặc lý do trả lại"></textarea>@error('decisionReason')<small class="nova-error">{{ $message }}</small>@enderror</label>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"><button type="button" wire:click="cancelDecision" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Hủy</button><button type="button" wire:click="rejectProposal" class="rounded-xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-700">Trả lại</button><button type="button" wire:click="approveProposal" class="rounded-xl bg-[#0f3d2e] px-4 py-2.5 text-sm font-semibold text-white">Duyệt giá cuối</button></div>
            </div>
        </div>
    @endif

    <style>
        .nova-field { width: 100%; border: 1px solid #cbd5e1; border-radius: .75rem; background: #fff; padding: .7rem .8rem; font-size: .875rem; color: #1e293b; }
        .nova-label { display: block; margin-bottom: .375rem; font-size: .875rem; font-weight: 500; color: #334155; }
        .nova-field:focus { outline: 2px solid transparent; border-color: #276c4b; box-shadow: 0 0 0 2px rgb(39 108 75 / .16); }
        .nova-error { display: block; margin-top: .35rem; color: #b91c1c; font-size: .75rem; }
    </style>
</div>
