<div class="nova-mobile-usable mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-[#C9A227]">Bảo mật · Nhật ký hoạt động</p>
                <h2 class="mt-1 text-xl font-semibold text-[#0f3d2e]">Nhật ký kiểm toán NOVA</h2>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Theo dõi người thao tác, hành động, thời điểm, lý do và thay đổi được ghi nhận. Nhật ký chỉ xem và chỉ Admin có quyền truy cập.</p>
            </div>
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-[#0f3d2e]"><span class="font-semibold">{{ number_format($total) }}</span> sự kiện đã ghi</div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form wire:submit="applyFilters" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-7">
            <label class="text-xs font-medium text-slate-600">Nhóm hoạt động
                <select wire:model="eventGroup" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Tất cả nhóm</option><option value="handover">Bàn giao nhân sự</option><option value="other">Hoạt động khác</option>
                </select>
                @error('eventGroup')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-medium text-slate-600">Sự kiện
                <select wire:model="eventFilter" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm"><option value="">Tất cả sự kiện</option>@foreach($events as $event)<option value="{{ $event }}">{{ $eventLabels[$event] ?? $event }}</option>@endforeach</select>
                @error('eventFilter')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-medium text-slate-600">Người thực hiện
                <input wire:model="actorSearch" placeholder="Tìm theo tên" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@error('actorSearch')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-medium text-slate-600">Đối tượng
                <input wire:model="subjectSearch" placeholder="Loại hồ sơ hoặc mã ID" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@error('subjectSearch')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-medium text-slate-600">Kết quả
                <select wire:model="resultFilter" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm"><option value="">Tất cả</option><option value="blocked">Bị chặn, thất bại, từ chối, khóa</option><option value="normal">Hoạt động bình thường</option></select>
                @error('resultFilter')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-medium text-slate-600">Từ ngày
                <input type="date" wire:model="dateFrom" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@error('dateFrom')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs font-medium text-slate-600">Đến ngày
                <input type="date" wire:model="dateTo" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@error('dateTo')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <div class="flex flex-wrap gap-2 sm:col-span-2 xl:col-span-7">
                <button class="min-h-11 rounded-xl bg-[#0f3d2e] px-5 py-2 text-sm font-semibold text-white">Lọc nhật ký</button>
                <button type="button" wire:click="clearFilters" class="min-h-11 rounded-xl border border-slate-200 px-5 py-2 text-sm font-medium text-slate-700">Xóa bộ lọc</button>
                <button type="button" wire:click="exportCsv" wire:loading.attr="disabled" wire:confirm="Xuất tối đa 5.000 dòng theo bộ lọc hiện tại ra file CSV? Việc xuất cũng được ghi vào nhật ký." class="min-h-11 rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-2 text-sm font-medium text-emerald-900">Xuất CSV</button>
                <span class="self-center text-xs text-slate-500">{{ $filtersApplied ? 'Đang hiển thị kết quả lọc.' : 'Đang hiển thị sự kiện mới nhất.' }}</span>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-[#0f3d2e]">Sự kiện gần đây</h3><p class="mt-1 text-xs text-slate-500">Mới nhất trước. Mở từng sự kiện để xem dữ liệu trước và sau đã lưu.</p></div>
        @if($logs->isEmpty())
            <div class="px-5 py-12 text-center text-sm text-slate-500">Không tìm thấy sự kiện phù hợp.</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($logs as $log)
                    @php($newValues = $log->new_values ?? [])
                    @php($transferred = $newValues['transferred'] ?? null)
                    <article class="space-y-3 p-5">
                        <div class="flex flex-col justify-between gap-2 md:flex-row md:items-start">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-[#0f3d2e]">{{ $eventLabels[$log->event] ?? $log->event }}</span>
                                    <span class="text-xs text-slate-500">{{ class_basename($log->subject_type ?: 'Không xác định') }}{{ $log->subject_id ? ' #'.$log->subject_id : '' }}</span>
                                </div>
                                <p class="mt-2 text-sm font-medium text-slate-800">{{ $log->actor?->name ?? 'Tài khoản đã ngừng liên kết' }}</p>
                            </div>
                            <time class="shrink-0 text-xs text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') }}</time>
                        </div>
                        @if($log->event === 'staff.handover_and_status_changed' && is_array($transferred))
                            <div class="flex flex-wrap gap-2 rounded-xl border border-emerald-100 bg-emerald-50/70 p-3 text-xs text-slate-700">
                                <span class="font-semibold text-[#0f3d2e]">Tổng kết:</span>
                                <span>{{ number_format($transferred['customers'] ?? 0) }} khách hàng</span><span>· {{ number_format($transferred['listings'] ?? 0) }} nguồn hàng</span><span>· {{ number_format($transferred['tasks'] ?? 0) }} công việc</span><span>· {{ number_format($transferred['notifications'] ?? 0) }} nhắc việc chưa đọc</span>
                            </div>
                        @endif
                        @if($log->reason)<p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700"><span class="font-medium">Lý do:</span> {{ $log->reason }}</p>@endif
                        @if($log->old_values || $log->new_values)
                            <details class="group rounded-xl border border-slate-200">
                                <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-2 px-4 py-2 text-sm font-medium text-slate-700"><span>Xem thay đổi trước và sau</span><span class="text-xs text-slate-400 group-open:hidden">Mở</span><span class="hidden text-xs text-slate-400 group-open:inline">Thu gọn</span></summary>
                                <div class="grid gap-3 border-t border-slate-100 p-4 md:grid-cols-2">
                                    <div><p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Trước</p><pre class="max-h-72 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-700">{{ json_encode($log->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>
                                    <div><p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Sau</p><pre class="max-h-72 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-700">{{ json_encode($log->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>
                                </div>
                            </details>
                        @endif
                        @if($log->ip_address || $log->user_agent)
                            <details class="text-xs text-slate-500"><summary class="min-h-11 cursor-pointer py-3">Thông tin phiên</summary><div class="space-y-1 rounded-lg bg-slate-50 p-3"><p>IP: {{ $log->ip_address ?: 'Không lưu' }}</p><p class="break-all">Thiết bị: {{ $log->user_agent ?: 'Không lưu' }}</p></div></details>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="border-t border-slate-100 p-4">{{ $logs->links() }}</div>
        @endif
    </section>
</div>
