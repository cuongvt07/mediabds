<div class="nova-mobile-usable mx-auto max-w-5xl space-y-6 p-4 sm:p-6 lg:p-8">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-medium text-[#C9A227]">ĐIỀU PHỐI · NỘI BỘ</p>
                <h2 class="mt-1 text-xl font-semibold text-[#0f3d2e]">Thông báo</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Nhắc việc được gửi đến nhân viên phụ trách trong NOVA. Thông báo không gửi tin cho khách hay ra kênh bên ngoài.</p>
            </div>
            @if($unreadCount > 0)
                <button wire:click="markAllRead" wire:confirm="Đánh dấu tất cả thông báo là đã đọc?" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#0f3d2e] px-4 py-2 text-sm font-semibold text-[#0f3d2e]">Đánh dấu tất cả đã đọc</button>
            @endif
        </div>
    </section>

    @if($successMessage)<p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ $successMessage }}</p>@endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div><h3 class="font-semibold text-[#0f3d2e]">Hộp thư thông báo</h3><p class="mt-1 text-xs text-slate-500">{{ number_format($unreadCount) }} chưa đọc</p></div>
            <select wire:model.live="filter" aria-label="Lọc thông báo" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="unread">Chưa đọc</option><option value="all">Tất cả</option></select>
        </header>
        @if($notifications->isEmpty())
            <div class="px-5 py-12 text-center"><p class="font-medium text-slate-700">Không có thông báo trong mục này</p><p class="mt-1 text-sm text-slate-500">Thông báo sẽ xuất hiện khi đến giờ nhắc công việc được giao cho bạn.</p></div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($notifications as $notification)
                    <article class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center {{ $notification->read_at ? 'bg-white' : 'bg-emerald-50/40' }}">
                        <div class="min-w-0">
                            @if($notification->content_visible)
                                <div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-slate-900">{{ $notification->title }}</h4>@if(!$notification->read_at)<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Mới</span>@endif</div>
                                <p class="mt-1 text-sm text-slate-600">{{ $notification->body }}</p>
                            @else
                                <div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold text-slate-900">Thông báo không còn trong phạm vi</h4>@if(!$notification->read_at)<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Mới</span>@endif</div>
                                <p class="mt-1 text-sm text-slate-600">Thông tin công việc đã được ẩn. Bạn có thể đánh dấu thông báo này là đã đọc.</p>
                            @endif
                            @if($notification->task_accessible && $notification->task->status === 'completed')
                                <p class="mt-2 inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Công việc đã hoàn thành · nhắc việc đã đóng</p>
                            @endif
                            <p class="mt-2 text-xs text-slate-500">{{ $notification->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-2">
                            @if($notification->task_accessible && $notification->task?->status !== 'completed')<a href="{{ route('nova.tasks', ['task' => $notification->task_id]) }}" class="inline-flex min-h-11 items-center rounded-lg bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Mở công việc</a>@endif
                            @if($notification->type === 'access_request' && auth()->user()->hasNovaRole(['admin']))<a href="{{ route('nova.security') }}" class="inline-flex min-h-11 items-center rounded-lg bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Mở Trung tâm bảo mật</a>@endif
                            @if(!$notification->read_at)<button wire:click="markRead({{ $notification->id }})" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Đánh dấu đã đọc</button>@endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="border-t border-slate-100 p-4">{{ $notifications->links() }}</div>
        @endif
    </section>
</div>
