<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4">
    @if($successMessage)<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#0f3d2e]">{{ $successMessage }}</div>@endif
    <div class="flex flex-wrap items-center justify-between gap-2">
        <nav class="flex min-h-11 min-w-0 flex-1 gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1" aria-label="CRM">
            <button type="button" wire:click="selectTab('needs')" class="min-h-9 shrink-0 rounded-lg px-3 text-[12px] font-semibold {{ $activeTab === 'needs' ? 'bg-[#0f3d2e] text-white' : 'text-slate-600 hover:bg-slate-50' }}">Nhu c&#7847;u kh&#225;ch</button>
            <button type="button" wire:click="selectTab('matches')" class="min-h-9 shrink-0 rounded-lg px-3 text-[12px] font-semibold {{ $activeTab === 'matches' ? 'bg-[#0f3d2e] text-white' : 'text-slate-600 hover:bg-slate-50' }}">Gh&#233;p s&#7843;n ph&#7849;m</button>
            <button type="button" wire:click="selectTab('care')" class="min-h-9 shrink-0 rounded-lg px-3 text-[12px] font-semibold {{ $activeTab === 'care' ? 'bg-[#0f3d2e] text-white' : 'text-slate-600 hover:bg-slate-50' }}">L&#7883;ch h&#7865;n & ch&#259;m s&#243;c</button>
        </nav>
        @if($activeTab === 'needs')<button wire:click="openForm" class="min-h-10 shrink-0 rounded-lg bg-[#0f3d2e] px-3 text-[12px] font-semibold text-white">+ Th&#234;m nhu c&#7847;u</button>@endif
        @if($activeTab === 'matches')<a href="{{ route('nova.matches') }}" class="inline-flex min-h-10 shrink-0 items-center rounded-lg border border-[#0f3d2e] px-3 text-[12px] font-semibold text-[#0f3d2e]">M&#7903; b&#224;n gh&#233;p</a>@endif
    </div>

    @if($activeTab === 'needs' && $showForm)
        <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex items-center justify-between"><div><h3 class="font-semibold text-[#0f3d2e]">Thông tin khách và nhu cầu</h3><p class="mt-1 text-xs text-slate-500">Hệ thống kiểm tra số điện thoại để tiếp tục hồ sơ khách đã có, tránh tạo trùng.</p></div><button wire:click="$set('showForm', false)" class="text-sm text-slate-500">Đóng</button></div>
            <form wire:submit="saveNeed" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <label class="text-sm">Họ tên *<input wire:model="form.name" class="mt-1 w-full rounded-xl border-slate-300" autocomplete="name">@error('form.name')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm">Số điện thoại *<input wire:model="form.phone" class="mt-1 w-full rounded-xl border-slate-300" autocomplete="tel">@error('form.phone')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm">Nhu cầu<select wire:model="form.transaction_type" class="mt-1 w-full rounded-xl border-slate-300"><option value="sale">Mua</option><option value="rent">Thuê</option></select></label>
                <label class="text-sm">Nguồn khách<input wire:model="form.source" placeholder="Giới thiệu, quảng cáo..." class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="text-sm">Loại bất động sản<input wire:model="form.property_type" placeholder="Nhà phố, đất nền..." class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="text-sm">Tỉnh/thành<input wire:model="form.province_name" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="text-sm">Quận/huyện<input wire:model="form.district_name" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="text-sm">Phường/xã<input wire:model="form.ward_name" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="text-sm">Ngân sách từ (VND)<input type="number" min="0" wire:model="form.budget_from" class="mt-1 w-full rounded-xl border-slate-300">@error('form.budget_from')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm">Ngân sách đến (VND)<input type="number" min="0" wire:model="form.budget_to" class="mt-1 w-full rounded-xl border-slate-300">@error('form.budget_to')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm">Diện tích từ (m²)<input type="number" step="0.01" min="0" wire:model="form.area_from" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="text-sm">Diện tích đến (m²)<input type="number" step="0.01" min="0" wire:model="form.area_to" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="text-sm md:col-span-2 xl:col-span-3">Tiêu chí khác / ghi chú<textarea wire:model="form.criteria_notes" rows="2" class="mt-1 w-full rounded-xl border-slate-300"></textarea></label>
                <div class="md:col-span-2 xl:col-span-3"><button class="rounded-xl bg-[#0f3d2e] px-5 py-3 text-sm font-semibold text-white">Lưu nhu cầu</button></div>
            </form>
        </section>
    @endif

    @if($activeTab === 'needs')
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-[#0f3d2e]">Nhu cầu được giao</h3><p class="mt-1 text-xs text-slate-500">Danh sách giới hạn theo tài khoản phụ trách và tuyến quản lý đang hiệu lực.</p></div>
        @if($needs->isEmpty())
            <div class="px-6 py-14 text-center"><div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-emerald-50 text-xl text-[#0f3d2e]">⌕</div><p class="mt-3 font-medium text-slate-700">Chưa có nhu cầu khách hàng</p><p class="mt-1 text-sm text-slate-500">Thêm khách đầu tiên để ghi nhận nhu cầu và tìm sản phẩm phù hợp.</p><button wire:click="openForm" class="mt-4 rounded-lg border border-emerald-800 px-4 py-2 text-sm font-semibold text-[#0f3d2e]">Thêm nhu cầu</button></div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($needs as $need)
                    <article class="grid gap-4 p-5 lg:grid-cols-[1fr_auto] lg:items-center">
                        <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-slate-800">{{ $need->customer->name }}</h4><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-[#0f3d2e]">{{ $need->customer->code }}</span><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $need->transaction_type === 'sale' ? 'Mua' : 'Thuê' }}</span></div>
                            <p class="mt-1 text-sm text-slate-600">{{ $need->customer->phone }} <span class="px-1 text-slate-300">•</span> {{ collect([$need->ward_name,$need->district_name,$need->province_name])->filter()->join(', ') ?: 'Chưa chọn khu vực' }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $need->property_type ?: 'Chưa chọn loại BĐS' }} <span class="px-1 text-slate-300">•</span> Ngân sách {{ $need->budget_from || $need->budget_to ? number_format((float)$need->budget_from,0,',','.') . ' – ' . number_format((float)$need->budget_to,0,',','.') . ' đ' : 'chưa xác định' }} <span class="px-1 text-slate-300">•</span> {{ $need->created_at->format('d/m/Y') }}</p>
<div class="mt-3 flex flex-wrap items-center gap-2"><span class="text-xs text-slate-500">Trạng thái:</span><select wire:change="updateLifecycle({{ $need->id }}, $event.target.value)" class="rounded-lg border-slate-300 py-1.5 text-xs"><option value="new" @selected($need->lifecycle_status === 'new')>Mới</option><option value="consulting" @selected($need->lifecycle_status === 'consulting')>Tư vấn</option><option value="matched" @selected($need->lifecycle_status === 'matched')>Đã ghép</option><option value="callback" @selected($need->lifecycle_status === 'callback')>Gọi lại</option><option value="viewing">Hẹn xem</option><option value="negotiating" @selected($need->lifecycle_status === 'negotiating')>Đàm phán</option><option value="transacted" @selected($need->lifecycle_status === 'transacted')>Giao dịch</option><option value="paused" @selected($need->lifecycle_status === 'paused')>Tạm dừng</option></select><span class="text-xs text-slate-500">Nguồn: {{ $need->source ?: 'Chưa ghi nhận' }}</span></div>
                        </div>
                        <div class="flex flex-wrap gap-2"><button wire:click="generateMatches({{ $need->id }})" wire:loading.attr="disabled" class="rounded-lg bg-[#0f3d2e] px-3 py-2 text-xs font-semibold text-white disabled:opacity-50">Tìm sản phẩm phù hợp</button><button wire:click="showMatches({{ $need->id }})" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">Xem đề xuất</button><button wire:click="showActivities({{ $need->customer_id }})" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">Lịch sử chăm sóc</button><button wire:click="beginAppointment({{ $need->id }})" class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-[#0f3d2e]">Tạo lịch hẹn</button></div>
                    </article>
                @endforeach
            </div><div class="border-t border-slate-100 p-4">{{ $needs->links() }}</div>
        @endif
    </section>
    @endif

    @if($activeTab === 'matches')
        @if($selectedNeedId)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><div><h3 class="font-semibold text-[#0f3d2e]">Đề xuất ghép sản phẩm</h3><p class="mt-1 text-xs text-slate-500">Điểm là mức đáp ứng các tiêu chí đã nhập, không phải quyết định tự động.</p></div><button wire:click="$set('selectedNeedId', null)" class="text-xs text-slate-500">Ẩn</button></div>
            @if($matches->isEmpty())<div class="px-5 py-10 text-center text-sm text-slate-500">Chưa có đề xuất. Chạy ghép để tìm trong kho NOVA đã được duyệt.</div>
            @else <div class="divide-y divide-slate-100">@foreach($matches as $match)<article class="grid gap-4 p-5 lg:grid-cols-[1fr_auto] lg:items-center"><div><div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold">{{ $match->listing->title }}</h4><span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-bold text-[#0f3d2e]">{{ $match->score }}% phù hợp</span><span class="text-xs text-slate-500">{{ ['suggested' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'introduced' => 'Đã giới thiệu', 'dismissed' => 'Đã loại', 'stale' => 'Không còn trong kho / đã đổi tiêu chí'][$match->status] ?? $match->status }}</span></div><p class="mt-1 text-sm text-slate-600">{{ collect([$match->listing->ward_name,$match->listing->district_name,$match->listing->province_name])->filter()->join(', ') }} • {{ $match->listing->property_type }} • {{ number_format((float)$match->listing->area,2,',','.') }} m²</p><div class="mt-2 flex flex-wrap gap-2">@foreach(($match->criteria ?? []) as $criterion)<span class="rounded-full px-2 py-1 text-[11px] {{ !($criterion['applicable'] ?? true) ? 'bg-slate-100 text-slate-500' : ($criterion['matched'] ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800') }}">{{ $criterion['matched'] ? '✓' : '!' }} {{ $criterion['label'] }}</span>@endforeach</div></div>@if($match->status === 'suggested')<div class="flex gap-2"><button wire:click="reviewMatch({{ $match->id }}, 'confirmed')" class="rounded-lg bg-[#0f3d2e] px-3 py-2 text-xs font-semibold text-white">Xác nhận phù hợp</button><button wire:click="reviewMatch({{ $match->id }}, 'dismissed')" class="rounded-lg border border-slate-200 px-3 py-2 text-xs">Loại</button></div>@elseif($match->status === 'confirmed')<button wire:click="markMatchIntroduced({{ $match->id }})" class="min-h-11 rounded-lg border border-[#C9A227] bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-950">Ghi nhận đã giới thiệu</button>@endif</article>@endforeach</div>@endif
        </section>
        @else
            <section class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center"><p class="text-[13px] font-semibold text-slate-700">Ch&#432;a ch&#7885;n nhu c&#7847;u</p><p class="mt-1 text-[12px] text-slate-500">Ch&#7885;n &ldquo;Xem &#273;&#7873; xu&#7845;t&rdquo; ho&#7863;c &ldquo;T&#236;m s&#7843;n ph&#7849;m ph&#249; h&#7907;p&rdquo; trong tab Nhu c&#7847;u kh&#225;ch.</p><button type="button" wire:click="selectTab('needs')" class="mt-3 min-h-10 rounded-lg border border-slate-300 px-3 text-[12px] font-semibold text-slate-700">&#272;&#7871;n danh s&#225;ch nhu c&#7847;u</button></section>
        @endif
    @endif

    @if($activeTab === 'care')
        @if($selectedNeedId)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between"><div><h3 class="font-semibold text-[#0f3d2e]">Lịch hẹn và phản hồi</h3><p class="mt-1 text-xs text-slate-500">Lịch hẹn được gắn với nhu cầu khách; tạo lịch không tự gửi thông báo.</p></div>@if(!$showAppointmentForm)<button wire:click="beginAppointment({{ $selectedNeedId }})" class="rounded-lg bg-[#0f3d2e] px-3 py-2 text-xs font-semibold text-white">+ Lịch hẹn</button>@endif</div>
            @if($showAppointmentForm)
                <form wire:submit="saveAppointment" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="text-sm">Thời gian<input type="datetime-local" wire:model="appointmentAt" class="mt-1 w-full rounded-lg border-slate-300">@error('appointmentAt')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="text-sm">Loại hẹn<select wire:model="appointmentType" class="mt-1 w-full rounded-lg border-slate-300"><option value="call">Gọi điện</option><option value="meeting">Gặp khách</option><option value="viewing">Xem bất động sản</option></select></label>
                    <label class="text-sm">Địa điểm<input wire:model="appointmentLocation" class="mt-1 w-full rounded-lg border-slate-300"></label>
                    <label class="text-sm">Ghi chú<input wire:model="appointmentNotes" class="mt-1 w-full rounded-lg border-slate-300"></label>
                    <div class="flex gap-2 sm:col-span-2 lg:col-span-4"><button class="rounded-lg bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Lưu lịch hẹn</button><button type="button" wire:click="$set('showAppointmentForm', false)" class="rounded-lg border border-slate-200 px-4 py-2 text-sm">Hủy</button></div>
                </form>
            @endif
            <div class="mt-4 divide-y divide-slate-100">@forelse($appointments as $appointment)<article class="flex flex-wrap justify-between gap-2 py-3"><div><p class="text-sm font-medium text-slate-800">{{ ['call' => 'Gọi điện', 'meeting' => 'Gặp khách', 'viewing' => 'Xem bất động sản'][$appointment->appointment_type] ?? $appointment->appointment_type }} · {{ $appointment->scheduled_at->format('d/m/Y H:i') }}</p><p class="mt-1 text-xs text-slate-500">{{ $appointment->location ?: 'Chưa ghi địa điểm' }} {{ $appointment->notes ? '· '.$appointment->notes : '' }}</p></div><div class="flex flex-wrap items-center gap-2"><span class="text-xs text-slate-500">{{ ['scheduled' => 'Đã lên lịch', 'completed' => 'Đã hoàn tất', 'cancelled' => 'Đã hủy'][$appointment->status] ?? $appointment->status }} ? {{ $appointment->creator?->name }}</span>@if($appointment->status === 'scheduled')<button wire:click="reviewAppointment({{ $appointment->id }}, 'completed')" class="rounded border px-2 py-1 text-xs">Ghi kết quả</button><button wire:click="reviewAppointment({{ $appointment->id }}, 'cancelled')" class="rounded border px-2 py-1 text-xs">Hủy</button>@endif</div>@if($reviewAppointmentId === $appointment->id)<form wire:submit="saveAppointmentFeedback" class="mt-3 flex w-full gap-2"><input wire:model="appointmentFeedback" placeholder="Kết quả / phản hồi của khách" class="min-w-0 flex-1 rounded border-slate-300 text-sm"><button class="rounded bg-[#0f3d2e] px-3 py-2 text-xs font-semibold text-white">Lưu kết quả</button>@error('appointmentFeedback')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</form>@endif</article>@empty<p class="py-5 text-center text-sm text-slate-500">Chưa có lịch hẹn cho nhu cầu này.</p>@endforelse</div>
        </section>
        @endif
        @if($activityCustomerId)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between"><div><h3 class="font-semibold text-[#0f3d2e]">Lịch sử chăm sóc</h3><p class="mt-1 text-xs text-slate-500">Ghi nhận trong customer_works hiện có, kèm nhân viên và ngày.</p></div><button wire:click="$set('activityCustomerId', null)" class="text-xs text-slate-500">Ẩn</button></div>
            <form wire:submit="logActivity" class="mt-4 flex flex-col gap-2 sm:flex-row"><textarea wire:model="activityContent" rows="2" placeholder="Cuộc gọi, phản hồi, lịch hẹn hoặc bước tiếp theo..." class="min-w-0 flex-1 rounded-xl border-slate-300"></textarea><button class="shrink-0 self-end rounded-xl bg-[#0f3d2e] px-4 py-3 text-sm font-semibold text-white">Ghi nhận</button></form>
            @error('activityContent')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            <div class="mt-5 space-y-3">@forelse($activities as $activity)<article class="rounded-xl bg-slate-50 p-4"><p class="text-sm text-slate-700">{{ $activity->content }}</p><p class="mt-2 text-xs text-slate-500">{{ $activity->work_date?->format('d/m/Y') }} · {{ $activity->user?->name ?? 'Nhân viên không còn hoạt động' }}</p></article>@empty<p class="py-5 text-center text-sm text-slate-500">Chưa có lịch sử chăm sóc.</p>@endforelse</div>
        </section>
        @endif
        @if(!$selectedNeedId && !$activityCustomerId)
            <section class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center"><p class="text-[13px] font-semibold text-slate-700">Ch&#432;a ch&#7885;n kh&#225;ch h&#224;ng</p><p class="mt-1 text-[12px] text-slate-500">M&#7903; l&#7883;ch s&#7917; ch&#259;m s&#243;c ho&#7863;c t&#7841;o l&#7883;ch h&#7865;n t&#7915; danh s&#225;ch nhu c&#7847;u</p><button type="button" wire:click="selectTab('needs')" class="mt-3 min-h-10 rounded-lg border border-slate-300 px-3 text-[12px] font-semibold text-slate-700">&#272;&#7871;n danh s&#225;ch nhu c&#7847;u</button></section>
        @endif
    @endif
</div>
