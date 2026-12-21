<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8">
    @if($successMessage)<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#0f3d2e]">{{ $successMessage }}</div>@endif
    @if($focusTaskId)<div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-[#0f3d2e]"><span>Đang mở công việc được liên kết từ thông báo.</span><button type="button" wire:click="clearFocus" class="min-h-11 rounded-lg border border-emerald-800/20 px-3 py-2 font-semibold">Xem tất cả công việc</button></div>@endif
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div><p class="text-xs font-medium text-[#C9A227]">THEO DÕI CÔNG VIỆC</p><h2 class="mt-1 text-lg font-semibold text-[#0f3d2e]">Công việc & lịch nhắc</h2><p class="mt-1 text-xs text-slate-500">Theo dõi người phụ trách, hạn và giờ nhắc. Nhắc việc được lưu trong NOVA; hoàn thành việc gắn khách sẽ cập nhật lịch sử chăm sóc.</p></div>
            <div class="flex shrink-0 flex-wrap gap-2"><a href="{{ route('nova.reminders') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#0f3d2e] px-4 py-2 text-xs font-semibold text-[#0f3d2e]">Xem nhắc việc</a><button wire:click="startNewTask" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-xs font-semibold text-white">+ Tạo công việc</button></div>
        </div>
    </section>

    @if($showForm)
        <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex items-center justify-between"><div><h3 class="font-semibold text-[#0f3d2e]">{{ $editingTaskId ? 'Cập nhật công việc' : 'Thông tin công việc' }}</h3><p class="mt-1 text-xs text-slate-500">Chỉ có thể giao cho chính bạn hoặc nhân sự thuộc nhánh bạn quản lý.</p></div><button wire:click="cancelForm" class="text-sm text-slate-500">Đóng</button></div>
            <form wire:submit="saveTask" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <label class="text-sm sm:col-span-2 xl:col-span-3">Tiêu đề *<input wire:model="title" maxlength="180" class="mt-1 w-full rounded-xl border-slate-300">@error('title')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm sm:col-span-2 xl:col-span-3">Nội dung<textarea wire:model="description" rows="2" class="mt-1 w-full rounded-xl border-slate-300"></textarea>@error('description')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm">Khách liên quan<select wire:model.live="customerId" class="mt-1 w-full rounded-xl border-slate-300"><option value="">Không gắn khách</option>@foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }} · {{ \App\Services\NovaAccessService::maskPhone($customer->phone) }}</option>@endforeach</select>@error('customerId')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                @if($customerId)<label class="text-sm">Nhu cầu đang hiệu lực<select wire:model="needId" class="mt-1 w-full rounded-xl border-slate-300"><option value="">Không chọn nhu cầu cụ thể</option>@foreach($needs as $need)<option value="{{ $need->id }}">{{ $need->transaction_type === 'rent' ? 'Thuê' : 'Mua' }} · {{ $need->property_type ?: 'Chưa xác định loại BĐS' }}</option>@endforeach</select>@error('needId')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>@endif
                <label class="text-sm">Người phụ trách<select wire:model="assigneeId" class="mt-1 w-full rounded-xl border-slate-300">@foreach($assignees as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select>@error('assigneeId')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm">Hạn xử lý<input type="datetime-local" wire:model="dueAt" class="mt-1 w-full rounded-xl border-slate-300">@error('dueAt')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="text-sm">Nhắc vào lúc<input type="datetime-local" wire:model="remindAt" class="mt-1 w-full rounded-xl border-slate-300">@error('remindAt')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <div class="flex items-end gap-2"><button class="rounded-xl bg-[#0f3d2e] px-5 py-3 text-sm font-semibold text-white">{{ $editingTaskId ? 'Lưu thay đổi' : 'Lưu công việc' }}</button><button type="button" wire:click="cancelForm" class="rounded-xl border border-slate-200 px-4 py-3 text-sm">Hủy</button></div>
            </form>
        </section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"><div><h3 class="font-semibold text-[#0f3d2e]">Danh sách công việc</h3><p class="mt-1 text-xs text-slate-500">Việc gắn khách nằm trong phạm vi khách được giao; việc nội bộ nằm trong phạm vi người phụ trách được phép xem.</p></div><div class="flex flex-wrap gap-2" role="group" aria-label="Lọc công việc">@foreach(['all' => 'Tất cả', 'active' => 'Cần xử lý', 'completed' => 'Đã hoàn thành'] as $key => $label)<button type="button" wire:click="setFilter('{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}" class="min-h-10 rounded-full border px-4 text-[12px] font-semibold {{ $filter === $key ? 'border-[#0f3d2e] bg-[#0f3d2e] text-white' : 'border-slate-300 text-slate-700 hover:bg-slate-50' }}">{{ $label }} ({{ $taskCounts[$key] }})</button>@endforeach</div></div>
        @if($tasks->isEmpty())<div class="p-10 text-center"><p class="font-medium text-slate-700">Chưa có công việc trong danh sách này</p><p class="mt-1 text-sm text-slate-500">Tạo công việc mới để theo dõi nội dung, hạn và lịch nhắc.</p></div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($tasks as $task)
                    <article class="flex flex-col gap-4 p-4 sm:px-6 md:flex-row md:items-start md:justify-between {{ $focusTaskId === $task->id ? 'bg-emerald-50 ring-1 ring-inset ring-emerald-200' : '' }}">
                        <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-slate-800">{{ $task->title }}</h4><span class="rounded-full px-2.5 py-1 text-[11px] font-medium {{ $task->status === 'completed' ? 'bg-emerald-50 text-emerald-800' : ($task->status === 'in_progress' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700') }}">{{ ['open' => 'Mới', 'in_progress' => 'Đang làm', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'][$task->status] ?? $task->status }}</span></div>
                            @if($task->description)<p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $task->description }}</p>@endif
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500"><span>Phụ trách: {{ $task->assignee?->name }}</span>@if($task->customer)<span>Khách: {{ $task->customer->name }} · {{ \App\Services\NovaAccessService::maskPhone($task->customer->phone) }}</span>@endif@if($task->due_at)<span class="{{ $task->status !== 'completed' && $task->due_at->isPast() ? 'font-semibold text-red-600' : '' }}">Hạn: {{ $task->due_at->format('d/m/Y H:i') }}</span>@endif@if($task->remind_at)<span>Nhắc: {{ $task->remind_at->format('d/m/Y H:i') }}</span>@endif</div>
                        </div>
                        @if($assignees->contains('id', (int) $task->assignee_user_id))<div class="flex shrink-0 flex-wrap gap-2">@if($task->status !== 'completed')@if($task->status === 'open')<button wire:click="setStatus({{ $task->id }}, 'in_progress')" class="min-h-11 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium">Bắt đầu</button>@endif<button wire:click="setStatus({{ $task->id }}, 'completed')" wire:confirm="Đánh dấu công việc này là hoàn thành?" class="min-h-11 rounded-lg bg-[#0f3d2e] px-3 py-2 text-xs font-semibold text-white">Hoàn thành</button>@endif<button wire:click="editTask({{ $task->id }})" class="min-h-11 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700">Sửa</button></div>@endif
                    </article>
                @endforeach
            </div>
            <div class="border-t border-slate-100 p-4">{{ $tasks->links() }}</div>
        @endif
    </section>
</div>
