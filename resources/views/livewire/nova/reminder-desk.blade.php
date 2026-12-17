<div class="nova-mobile-usable mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><p class="text-sm font-medium text-[#C9A227]">Điều phối · Nhắc việc nội bộ</p><div class="mt-1 flex flex-col justify-between gap-3 sm:flex-row sm:items-center"><div><h2 class="text-xl font-semibold text-[#0f3d2e]">Nhắc việc & lịch hẹn</h2><p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Tổng hợp giờ nhắc, hạn công việc và lịch hẹn sắp tới trong phạm vi được giao. Đây là màn xem nội bộ; không gửi tin nhắn hoặc thông báo cho khách hàng.</p></div><a href="{{ route('nova.tasks') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Quản lý công việc</a></div></section>

    <section class="grid gap-4 sm:grid-cols-3"><article class="rounded-2xl border border-amber-200 bg-amber-50 p-5"><p class="text-sm text-amber-900">Giờ nhắc đã đến</p><p class="mt-2 text-3xl font-bold text-amber-900">{{ number_format($dueReminders) }}</p><p class="mt-1 text-xs text-amber-800">Công việc chưa hoàn tất</p></article><article class="rounded-2xl border border-red-200 bg-red-50 p-5"><p class="text-sm text-red-900">Công việc quá hạn</p><p class="mt-2 text-3xl font-bold text-red-900">{{ number_format($overdueCount) }}</p><p class="mt-1 text-xs text-red-800">Còn ở trạng thái mở hoặc đang làm</p></article><article class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5"><p class="text-sm text-emerald-900">Lịch hẹn trong 7 ngày</p><p class="mt-2 text-3xl font-bold text-emerald-900">{{ number_format($nextAppointments) }}</p><p class="mt-1 text-xs text-emerald-800">Khách hàng thuộc phạm vi được giao</p></article></section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><header class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center"><div><h3 class="font-semibold text-[#0f3d2e]">Danh sách nhắc công việc</h3><p class="mt-1 text-xs text-slate-500">Nhóm trưởng chỉ thấy việc của mình, nhân viên trực thuộc đúng nhánh hoặc khách đang phụ trách.</p></div><select wire:model.live="filter" aria-label="Lọc công việc" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="due">Giờ nhắc đã đến</option><option value="overdue">Quá hạn</option><option value="upcoming">7 ngày tới</option><option value="all">Tất cả việc đang mở</option></select></header>
        @if($successMessage)<p role="status" class="m-4 rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ $successMessage }}</p>@endif
        @if($tasks->isEmpty())<div class="px-5 py-12 text-center"><p class="font-medium text-slate-700">Không có công việc trong mục này</p><p class="mt-1 text-sm text-slate-500">Lịch nhắc và hạn xử lý được quản lý từ phân hệ Công việc.</p><a href="{{ route('nova.tasks') }}" class="mt-3 inline-flex min-h-11 items-center px-3 text-sm font-semibold text-[#0f3d2e]">Mở công việc →</a></div>@else<div class="divide-y divide-slate-100">@foreach($tasks as $task)<article class="flex flex-col justify-between gap-3 p-5 sm:flex-row sm:items-center"><div class="min-w-0"><h4 class="font-semibold text-slate-800">{{ $task->title }}</h4><p class="mt-1 text-xs text-slate-500">Phụ trách: {{ $task->assignee?->name ?? 'Chưa xác định' }} · {{ $task->status === 'in_progress' ? 'Đang làm' : 'Đang mở' }}</p><div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs"><span class="{{ $task->remind_at && $task->remind_at->lte(now()) ? 'font-semibold text-amber-800' : 'text-slate-500' }}">Nhắc lúc: {{ $task->remind_at?->format('d/m/Y H:i') ?? 'Chưa đặt' }}</span><span class="{{ $task->due_at && $task->due_at->lt(now()) ? 'font-semibold text-red-700' : 'text-slate-500' }}">Hạn: {{ $task->due_at?->format('d/m/Y H:i') ?? 'Chưa đặt' }}</span></div></div><div class="flex flex-wrap gap-2"><a href="{{ route('nova.tasks') }}" class="inline-flex min-h-11 shrink-0 items-center rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Cập nhật công việc</a>@if(auth()->user()->hasNovaRole(['admin']) || in_array((int) $task->assignee_user_id, $manageableAssigneeIds, true))<button type="button" wire:click="completeTask({{ $task->id }})" wire:confirm="Đánh dấu công việc này là hoàn thành?" class="inline-flex min-h-11 shrink-0 items-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Hoàn thành</button>@endif</div></article>@endforeach</div><div class="border-t border-slate-100 p-4">{{ $tasks->links() }}</div>@endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><header class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-[#0f3d2e]">Lịch hẹn 7 ngày tới</h3><p class="mt-1 text-xs text-slate-500">Không hiển thị số điện thoại hay thông tin liên hệ của khách.</p></header>@if($appointments->isEmpty())<div class="px-5 py-10 text-center text-sm text-slate-500">Chưa có lịch hẹn sắp tới.</div>@else<div class="divide-y divide-slate-100">@foreach($appointments as $appointment)<article class="flex flex-wrap items-center justify-between gap-3 p-5"><div><p class="font-medium text-slate-800">{{ ['call' => 'Gọi điện', 'meeting' => 'Gặp khách', 'viewing' => 'Xem bất động sản'][$appointment->appointment_type] ?? $appointment->appointment_type }}</p><p class="mt-1 text-sm text-slate-600">{{ $appointment->scheduled_at->format('D, d/m/Y H:i') }}</p><p class="mt-1 text-xs text-slate-500">{{ $appointment->location ?: 'Chưa ghi địa điểm' }}</p></div><span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-800">Đã lên lịch</span></article>@endforeach</div>@endif</section>
    <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <header class="border-b border-amber-100 bg-amber-50 px-5 py-4">
            <h3 class="font-semibold text-amber-950">Lịch đã qua giờ cần cập nhật</h3>
            <p class="mt-1 text-xs text-amber-900">{{ number_format($appointmentOutcomeCount) }} lịch vẫn đang chờ kết quả. Không hiển thị danh tính hoặc thông tin liên hệ khách hàng.</p>
        </header>
        @if($appointmentsNeedingOutcome->isEmpty())
            <div class="px-5 py-10 text-center text-sm text-slate-500">Không có lịch hẹn nào cần cập nhật kết quả.</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($appointmentsNeedingOutcome as $appointment)
                    <article class="space-y-3 p-5">
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                            <div>
                                <p class="font-medium text-slate-800">{{ ['call' => 'Gọi điện', 'meeting' => 'Gặp khách', 'viewing' => 'Xem bất động sản'][$appointment->appointment_type] ?? $appointment->appointment_type }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $appointment->scheduled_at->format('D, d/m/Y H:i') }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $appointment->location ?: 'Chưa ghi địa điểm' }}</p>
                            </div>
                            @if($reviewAppointmentId !== $appointment->id)
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="beginAppointmentReview({{ $appointment->id }})" class="min-h-11 rounded-lg bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Ghi kết quả</button>
                                    <button type="button" wire:click="cancelAppointment({{ $appointment->id }})" wire:confirm="Hủy lịch hẹn này?" class="min-h-11 rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Hủy lịch</button>
                                </div>
                            @endif
                        </div>
                        @if($reviewAppointmentId === $appointment->id)
                            <form wire:submit="saveAppointmentOutcome" class="space-y-3 rounded-xl bg-slate-50 p-4">
                                <label class="block text-sm font-medium text-slate-700">Kết quả / phản hồi sau cuộc hẹn
                                    <textarea wire:model="appointmentFeedback" rows="3" maxlength="2000" required class="mt-1 w-full rounded-xl border-slate-300 text-base" placeholder="Ghi nội dung chăm sóc đã thực hiện"></textarea>
                                    @error('appointmentFeedback')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                                </label>
                                <div class="flex flex-wrap gap-2"><button class="min-h-11 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Lưu kết quả</button><button type="button" wire:click="$set('reviewAppointmentId', null)" class="min-h-11 rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700">Đóng</button></div>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
        @if($successMessage)<p role="status" class="m-4 rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ $successMessage }}</p>@endif
    </section>
</div>
