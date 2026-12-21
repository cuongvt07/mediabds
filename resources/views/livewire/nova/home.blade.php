@php($novaRoles = ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])
@php($novaUnread = auth()->user()->novaNotifications()->whereNull('read_at')->count())

<div>
<div class="-m-3 lg:hidden">
    <div class="relative overflow-hidden bg-gradient-to-b from-[#e3f5ec] to-[#d4eee2]">
        <div class="relative flex items-center gap-3 px-4 pb-1 pt-4">
            <x-nova-logo :size="60" />
            <div class="min-w-0 flex-1"><p class="text-2xl font-bold leading-tight text-[#0f3d2e]">NOVA Living</p><p class="text-[10px] font-semibold uppercase tracking-wide text-slate-600">Kiến tạo cuộc sống thịnh vượng</p></div>
            <a href="{{ route('nova.notifications') }}" aria-label="Thông báo, {{ $novaUnread }} chưa đọc" class="relative grid h-11 w-11 place-items-center rounded-full text-[#0f3d2e]"><x-nova-icon name="icon-thong-bao" class="h-6 w-6"/>@if($novaUnread > 0)<span class="absolute right-0.5 top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $novaUnread > 99 ? '99+' : $novaUnread }}</span>@endif</a>
        </div>
        <img src="{{ asset('nova-assets/art/header-banner.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none relative mt-1 block h-auto w-full">
    </div>
    <div class="relative -mt-8 space-y-5 px-4 pb-6">
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-white p-5 shadow-lg shadow-emerald-950/5">
            <img src="{{ asset('nova-assets/art/house-wide.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-2 -right-6 h-24 w-auto mix-blend-multiply">
            <div class="flex items-center gap-2 text-sm text-slate-700"><span class="text-2xl" aria-hidden="true">👋</span><span>Xin chào,<br><strong class="text-base text-[#0f3d2e]">{{ auth()->user()->name }}</strong></span></div>
            <h2 class="mt-3 text-2xl font-bold leading-tight text-[#0f3d2e]">Không gian vận hành <span class="text-3xl">NOVA Living</span></h2>
            <p class="mt-2 max-w-[58%] text-sm leading-6 text-slate-600">Mọi công việc và dữ liệu NOVA trong tầm tay.</p>
        </section>
        <section aria-label="Truy cập nhanh">
            <h3 class="mb-3 flex items-center gap-2 text-lg font-bold text-[#0f3d2e]"><span class="h-5 w-1 rounded-full bg-[#1f7a4f]"></span>Truy cập nhanh</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><x-nova-icon name="icon-nhan-su" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Tài khoản</p><p class="mt-1 break-all text-xs text-slate-600">{{ auth()->user()->novaStaffProfile->staff_code }}</p></div>
                @if(auth()->user()->hasNovaRole($novaRoles))
                    <a href="{{ route('nova.inventory') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-kho-bds" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Kho bất động sản</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Sản phẩm đã xác minh và duyệt giá.</p></a>
                @endif
                @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']))
                    <a href="{{ route('nova.listings') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-nguon-hang" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Nguồn hàng</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Đăng ký và theo dõi hồ sơ.</p></a>
                @else
                    <a href="{{ route('nova.reports') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-bao-cao" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Báo cáo</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Hoạt động trong phạm vi được giao.</p></a>
                @endif
                @if(auth()->user()->hasNovaRole($novaRoles))
                    <a href="{{ route('nova.customers') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-crm-khach-hang" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Hỗ trợ &amp; CSKH</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Đồng hành cùng khách hàng.</p></a>
                @endif
            </div>
        </section>
    </div>
</div>

<div class="mx-auto hidden max-w-[1500px] space-y-5 lg:block">
    <section class="relative isolate overflow-hidden rounded-3xl bg-[#0b3b2a] shadow-sm" aria-label="Chào mừng">
        <img src="{{ asset('nova-assets/art/header-banner.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-80 [mask-image:linear-gradient(to_right,transparent,black_60%)]">
        <div class="relative z-10 flex min-h-[250px] items-start justify-between gap-6 p-8 xl:p-10">
            <div class="self-center">
                <h2 class="text-4xl font-extrabold tracking-wide text-white">NOVA LIVING</h2>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-[#E3C565]">Kiến tạo cuộc sống thịnh vượng</p>
                <p class="mt-4 text-base text-white/90">Kết nối · Đồng hành · Phát triển</p>
                <p class="mt-3 text-sm text-white/75">Xin chào, <span class="font-semibold text-white">{{ auth()->user()->name }}</span> · {{ auth()->user()->novaStaffProfile->staff_code }}</p>
            </div>
            <div class="w-full max-w-md shrink-0 rounded-2xl bg-white/95 p-4 shadow-lg backdrop-blur" role="group" aria-label="Vai trò hiện tại">
                <div class="flex flex-wrap items-center gap-3"><span class="font-semibold text-slate-800">Vai trò hiện tại</span><span class="rounded-full bg-[#0f6b45] px-3 py-1 text-sm font-bold text-white">{{ $roleLabel }}</span><span class="ml-auto inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Đang hoạt động</span></div>
                <div class="mt-3 grid grid-cols-3 gap-2">
                    @foreach($roleTiles as $key => $label)
                        @php($isCurrent = $key === $role)
                        @php($isShown = $key === $shownRole)
                        @if($isAdmin)
                            <button type="button" wire:click="setPreviewRole('{{ $key }}')" aria-pressed="{{ $isShown ? 'true' : 'false' }}" class="min-h-14 rounded-xl px-2 py-2 text-center text-xs font-semibold transition {{ $isShown ? 'bg-emerald-100 text-[#0f3d2e] ring-2 ring-[#0f6b45]' : 'bg-slate-50 text-slate-700 hover:bg-emerald-50' }}">{{ $label }}@if($isCurrent)<span class="block text-[10px] font-normal text-emerald-700">vai trò của bạn</span>@endif</button>
                        @else
                            <div @if($isCurrent) aria-current="true" @endif class="grid min-h-14 place-items-center rounded-xl px-2 py-2 text-center text-xs font-semibold {{ $isCurrent ? 'bg-emerald-100 text-[#0f3d2e] ring-2 ring-[#0f6b45]' : 'bg-slate-50 text-slate-400' }}">{{ $label }}</div>
                        @endif
                    @endforeach
                </div>
                @if($isAdmin && $previewRole)
                    <p class="mt-3 flex items-center justify-between gap-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">Đang xem trước chức năng của vai trò khác. Quyền và dữ liệu của bạn không đổi.<button type="button" wire:click="clearPreview" class="shrink-0 font-semibold underline">Quay lại</button></p>
                @elseif(! $isAdmin)
                    <p class="mt-3 text-xs text-slate-500">Vai trò do Quản trị viên cấp; bạn chỉ dùng được chức năng của vai trò này.</p>
                @endif
            </div>
        </div>
    </section>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem] xl:items-start">
        <div class="min-w-0 space-y-5">
            <section class="rounded-3xl border border-emerald-900/10 bg-white p-5 shadow-sm" aria-label="Tổng quan">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div><h3 class="text-lg font-bold text-[#0f3d2e]">{{ $isAdmin ? 'Tổng quan vận hành' : 'Tổng quan của bạn' }}</h3><p class="text-xs text-slate-500">{{ $isAdmin ? 'Số liệu toàn hệ thống NOVA.' : 'Chỉ gồm nguồn, khách hàng và công việc thuộc phạm vi của bạn.' }}</p></div>
                    <label class="text-sm"><span class="sr-only">Khoảng thời gian</span><select wire:model.live="period" class="min-h-10 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">@foreach($periods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach($cards as [$label, $value, $tone, $icon, $hint, $delta])
                        <div class="flex items-center gap-3 rounded-2xl border p-4 {{ $tone }}"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/80"><x-nova-icon :name="$icon" class="h-6 w-6"/></span><div><p class="text-3xl font-extrabold leading-none text-[#0f3d2e]">{{ str_pad((string) $value, 2, '0', STR_PAD_LEFT) }}</p><p class="mt-1 text-sm font-medium text-slate-800">{{ $label }}</p><p class="text-[11px] text-slate-500">{{ $hint }}</p>@if($delta !== null)<p class="mt-0.5 text-[11px] font-semibold {{ $delta > 0 ? 'text-emerald-700' : ($delta < 0 ? 'text-rose-700' : 'text-slate-500') }}">{{ $delta > 0 ? '▲ +' . $delta : ($delta < 0 ? '▼ ' . $delta : '＝ 0') }} so với kỳ trước</p>@endif</div></div>
                    @endforeach
                </div>
                <div class="mt-4 rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-4">
                    <div class="flex items-center justify-between"><h4 class="font-bold uppercase tracking-wide text-slate-800">Công việc cần xử lý</h4><a href="{{ route('nova.tasks') }}" class="text-xs font-semibold text-[#0f6b45]">Xem tất cả →</a></div>
                    @if($todo->isEmpty())<p class="mt-3 text-sm text-slate-600">Không có việc tồn đọng. Mọi thứ đang theo kịp.</p>@else
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($todo as [$label, $count, $route])<li><a href="{{ route($route) }}" class="flex items-center gap-3 rounded-xl bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm ring-1 ring-amber-100 hover:ring-[#0f6b45]"><span class="grid h-8 min-w-8 place-items-center rounded-lg bg-amber-100 px-1 text-sm font-bold text-amber-900">{{ str_pad((string) $count, 2, '0', STR_PAD_LEFT) }}</span>{{ $label }}</a></li>@endforeach</ul>
                    @endif
                </div>
            </section>

            <div class="grid gap-5 2xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                <section class="rounded-3xl border border-emerald-900/10 bg-white p-5 shadow-sm" aria-label="Biểu đồ hoạt động">
                    <div class="flex items-center justify-between"><h3 class="text-lg font-bold text-[#0f3d2e]">Biểu đồ hoạt động</h3><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">{{ $periods[$period] }}</span></div>
                    <div class="mt-4 flex h-48 items-end gap-2 border-b border-l border-slate-200 px-2 pb-0.5" role="img" aria-label="Biểu đồ số nguồn nộp và khách hàng mới theo thời gian">
                        @foreach($chart as $bucket)
                            <div class="flex h-full min-w-0 flex-1 flex-col justify-end"><div class="flex flex-1 items-end justify-center gap-1"><div class="w-3 rounded-t bg-[#0f6b45] sm:w-4" style="height: {{ max(2, $bucket['sources'] / $chartMax * 100) }}%" title="{{ $bucket['sources'] }} nguồn"></div><div class="w-3 rounded-t bg-emerald-300 sm:w-4" style="height: {{ max(2, $bucket['customers'] / $chartMax * 100) }}%" title="{{ $bucket['customers'] }} khách hàng"></div></div><p class="mt-1 text-center text-[11px] text-slate-500">{{ $bucket['label'] }}</p></div>
                        @endforeach
                    </div>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600"><span class="inline-flex items-center gap-4"><span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-[#0f6b45]"></span>Nguồn nộp</span><span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-300"></span>Khách hàng mới</span></span><span>Cột cao nhất = {{ $chartMax }}</span></div>
                </section>
                <section class="rounded-3xl border border-emerald-900/10 bg-white p-5 shadow-sm" aria-label="Hoạt động gần đây">
                    <div class="flex items-center justify-between"><h3 class="text-lg font-bold text-[#0f3d2e]">Hoạt động gần đây</h3><a href="{{ route('nova.profile') }}" class="text-xs font-semibold text-[#0f6b45]">Xem tất cả →</a></div>
                    @if($activity->isEmpty())<p class="mt-4 text-sm text-slate-500">Chưa có hoạt động nào được ghi nhận.</p>@else
                        <ol class="mt-4 space-y-3 border-l-2 border-emerald-100 pl-4">@foreach($activity as $item)<li class="relative"><span class="absolute -left-[1.4rem] top-1.5 h-2.5 w-2.5 rounded-full bg-[#0f6b45] ring-4 ring-white"></span><p class="text-sm font-medium text-slate-800">{{ $eventLabels[$item->event] ?? $item->event }}</p><p class="text-xs text-slate-400">{{ $item->created_at?->diffForHumans() }}</p></li>@endforeach</ol>
                    @endif
                </section>
            </div>
        </div>

        <aside class="space-y-5">
            <section class="rounded-3xl border border-emerald-900/10 bg-white p-5 shadow-sm" aria-label="Chức năng theo vai trò">
                <h3 class="flex items-center gap-2 text-lg font-bold text-[#0f3d2e]"><span class="text-[#C9A227]" aria-hidden="true">★</span>Chức năng dành cho {{ $roleTiles[$shownRole] ?? '' }}</h3>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    @foreach($shortcuts as [$label, $route, $icon])
                        <a href="{{ route($route) }}" class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-2xl bg-slate-50 p-3 text-center text-sm font-semibold text-[#0f3d2e] ring-1 ring-slate-100 transition hover:-translate-y-0.5 hover:bg-emerald-50 hover:ring-emerald-200"><x-nova-icon :name="$icon" class="h-7 w-7 text-[#0f6b45]"/>{{ $label }}</a>
                    @endforeach
                </div>
            </section>
            <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-[#0f3d2e] to-[#0b5a3a] p-5 text-white shadow-sm" aria-label="Hồ sơ của bạn">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#E3C565]">Hồ sơ của bạn</p>
                <p class="mt-2 text-xl font-bold">{{ auth()->user()->name }}</p>
                <p class="mt-1 inline-block rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold">{{ $roleLabel }}</p>
                <p class="mt-3 text-sm leading-6 text-white/80">{{ $roleScope }}</p>
                <a href="{{ route('nova.profile') }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-gradient-to-r from-[#C9A227] to-[#E3C565] px-4 py-2.5 text-sm font-bold text-[#0f3d2e]">Xem hồ sơ cá nhân →</a>
            </section>
        </aside>
    </div>
</div>

</div>
