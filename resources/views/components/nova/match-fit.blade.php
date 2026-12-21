@props(['need', 'match'])
@php
    $listing = $match->listing;
    $approved = $listing->novaValuations->where('valuation_type', 'approved_final')->where('status', 'approved')->first();
    $price = $approved ? (float) $approved->amount : null;
    $criteria = collect($match->criteria ?? []);
    $unmet = $criteria->filter(fn ($c) => ($c['applicable'] ?? true) && ! ($c['matched'] ?? false));
    $unknown = $criteria->filter(fn ($c) => ! ($c['applicable'] ?? true));
    $budgetTo = (float) ($need->budget_to ?: 0);
    $fmt = fn (float $v) => number_format($v, 0, ',', '.') . ' đ';
    $remarks = [];
    foreach ($criteria->where('matched', true)->where('applicable', true) as $c) $remarks[] = '✓ ' . $c['label'];
    foreach ($unmet as $c) $remarks[] = '△ ' . $c['label'] . ' — chưa đạt';
    $budgetLine = null;
    if ($price && $budgetTo > 0) {
        $left = $budgetTo - $price;
        $budgetLine = $left >= 0
            ? 'Giá cuối đã duyệt ' . $fmt($price) . ', còn lại ' . $fmt($left) . ' (≈ ' . number_format($left / $budgetTo * 100, 1, ',', '.') . '% ngân sách tối đa).'
            : 'Giá cuối đã duyệt ' . $fmt($price) . ' vượt ngân sách tối đa ' . $fmt(-$left) . '.';
    }
    $badge = $unmet->isNotEmpty() ? ['Cần cân nhắc', 'bg-amber-100 text-amber-900'] : ($unknown->count() > 1 ? ['Cần bổ sung tiêu chí', 'bg-slate-100 text-slate-700'] : ['Phù hợp sơ bộ', 'bg-emerald-100 text-emerald-800']);
    $checks = [];
    foreach ($unmet as $c) $checks[] = 'Hỏi khách có chấp nhận tiêu chí chưa đạt: ' . $c['label'];
    foreach ($unknown as $c) $checks[] = 'Khách chưa nêu rõ: ' . $c['label'];
    $checks[] = 'Xác minh lại pháp lý, hiện trạng và tình trạng còn bán với người phụ trách sản phẩm.';
    $place = collect([$listing->ward_name, $listing->district_name, $listing->province_name])->filter()->join(', ');
    $message = 'Chào anh/chị ' . $need->customer->name . ', em gửi thông tin sản phẩm ' . ($listing->code ?: 'SP-' . $listing->id) . ' phù hợp nhu cầu của mình: '
        . trim(($listing->property_type ?: 'Bất động sản') . ' tại ' . $place) . ', diện tích ' . number_format((float) $listing->area, 1, ',', '.') . ' m²'
        . ($price ? ', giá ' . $fmt($price) : '') . '. Anh/chị cho em biết thời gian thuận tiện để em tư vấn thêm và sắp xếp lịch xem nhà ạ.';
@endphp
<details class="mt-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3 text-sm">
    <summary class="cursor-pointer select-none font-semibold text-[#0f3d2e]">Đánh giá mức độ phù hợp <span class="ml-2 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span></summary>
    <div class="mt-3 space-y-3 text-slate-700">
        @if($budgetLine)<p><b>Ngân sách:</b> {{ $budgetLine }}</p>@endif
        @if($remarks)<div><p class="font-medium">Nhận xét</p><ul class="mt-1 list-disc space-y-0.5 pl-5 text-[13px]">@foreach($remarks as $r)<li>{{ $r }}</li>@endforeach</ul></div>@endif
        <div><p class="font-medium">Cần xác minh trước khi giới thiệu</p><ul class="mt-1 list-disc space-y-0.5 pl-5 text-[13px]">@foreach($checks as $c)<li>{{ $c }}</li>@endforeach</ul></div>
        <p class="text-xs text-slate-500">Đây là nhận xét theo tiêu chí đã nhập, không phải quyết định tự động; nhân viên kiểm tra trước khi giới thiệu.</p>
        @if(in_array($match->status, ['confirmed', 'introduced'], true))
            <div x-data="{ copied: false }" class="rounded-lg border border-emerald-200 bg-white p-3">
                <p class="text-xs font-semibold text-slate-600">Tin nhắn giới thiệu (chỉ sao chép, NOVA không tự gửi; không có địa chỉ chính xác hay liên hệ chủ nhà)</p>
                <p x-ref="msg" class="mt-1 whitespace-pre-line text-[13px]">{{ $message }}</p>
                <button type="button" x-on:click="navigator.clipboard.writeText($refs.msg.innerText).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" class="mt-2 min-h-10 rounded-lg border border-[#0f3d2e] px-3 text-[12px] font-semibold text-[#0f3d2e]"><span x-show="!copied">Sao chép tin nhắn</span><span x-show="copied" x-cloak>Đã sao chép</span></button>
            </div>
        @endif
    </div>
</details>
