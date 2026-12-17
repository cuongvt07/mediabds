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

<div class="mx-auto hidden max-w-7xl space-y-6 lg:block">
    <section class="relative isolate min-h-[270px] overflow-hidden rounded-3xl border border-emerald-900/10 bg-gradient-to-br from-[#f3fbf6] via-white to-[#d4eee2] shadow-sm">
        <img src="{{ asset('nova-assets/art/header-banner.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-[58%] w-full object-cover object-center opacity-90 [mask-image:linear-gradient(to_bottom,transparent,black_25%)]">
        <img src="{{ asset('nova-assets/art/house-wide.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-5 right-8 z-0 hidden h-52 w-auto mix-blend-multiply xl:block">
        <div class="relative z-10 flex min-h-[270px] items-start justify-between gap-8 p-8 xl:p-10">
            <div class="max-w-3xl">
                <div class="flex items-center gap-4">
                    <x-nova-logo :size="88" />
                    <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-[#a68119]">Kiến tạo cuộc sống thịnh vượng</p><h2 class="mt-1 text-3xl font-bold text-[#0f3d2e]">NOVA Living</h2></div>
                </div>
                <p class="mt-6 text-sm font-medium text-slate-600">Xin chào, <span class="font-bold text-[#0f3d2e]">{{ auth()->user()->name }}</span></p>
                <h3 class="mt-1 text-2xl font-semibold text-[#0f3d2e]">Không gian vận hành của bạn</h3>
                <p class="mt-2 text-sm text-slate-600">Truy cập nhanh các khu vực làm việc NOVA.</p>
            </div>
            <div class="hidden shrink-0 rounded-2xl border border-white/80 bg-white/85 px-5 py-4 text-right shadow-sm backdrop-blur xl:block">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Mã nhân sự</p>
                <p class="mt-1 text-lg font-bold text-[#0f3d2e]">{{ auth()->user()->novaStaffProfile->staff_code }}</p>
            </div>
        </div>
    </section>

    <section aria-label="Truy cập nhanh">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="flex items-center gap-2 text-lg font-bold text-[#0f3d2e]"><span class="h-5 w-1 rounded-full bg-[#1f7a4f]"></span>Truy cập nhanh</h3>
            <span class="text-xs text-slate-500">{{ auth()->user()->novaStaffProfile->staff_code }}</span>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @if(auth()->user()->hasNovaRole($novaRoles))
                <a href="{{ route('nova.inventory') }}" class="group rounded-2xl border border-emerald-900/10 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-700/30 hover:shadow-md"><span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-[#1f7a4f]"><x-nova-icon name="icon-kho-bds" class="h-7 w-7"/></span><p class="mt-4 text-base font-bold text-[#0f3d2e]">Kho bất động sản</p><p class="mt-1 text-sm text-slate-600">Sản phẩm đã xác minh và duyệt giá.</p><span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1f7a4f]">Mở kho <span aria-hidden="true">→</span></span></a>
            @endif
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']))
                <a href="{{ route('nova.listings') }}" class="group rounded-2xl border border-emerald-900/10 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-700/30 hover:shadow-md"><span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-[#1f7a4f]"><x-nova-icon name="icon-nguon-hang" class="h-7 w-7"/></span><p class="mt-4 text-base font-bold text-[#0f3d2e]">Nguồn hàng</p><p class="mt-1 text-sm text-slate-600">Đăng ký và theo dõi hồ sơ trong phạm vi.</p><span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1f7a4f]">Mở nguồn hàng <span aria-hidden="true">→</span></span></a>
            @else
                <a href="{{ route('nova.reports') }}" class="group rounded-2xl border border-emerald-900/10 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-700/30 hover:shadow-md"><span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-[#1f7a4f]"><x-nova-icon name="icon-bao-cao" class="h-7 w-7"/></span><p class="mt-4 text-base font-bold text-[#0f3d2e]">Báo cáo</p><p class="mt-1 text-sm text-slate-600">Hoạt động NOVA trong phạm vi được giao.</p><span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1f7a4f]">Mở báo cáo <span aria-hidden="true">→</span></span></a>
            @endif
            @if(auth()->user()->hasNovaRole($novaRoles))
                <a href="{{ route('nova.customers') }}" class="group rounded-2xl border border-emerald-900/10 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-700/30 hover:shadow-md"><span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-[#1f7a4f]"><x-nova-icon name="icon-crm-khach-hang" class="h-7 w-7"/></span><p class="mt-4 text-base font-bold text-[#0f3d2e]">Hỗ trợ &amp; CSKH</p><p class="mt-1 text-sm text-slate-600">Nhu cầu, chăm sóc và lịch hẹn khách hàng.</p><span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#1f7a4f]">Mở CRM <span aria-hidden="true">→</span></span></a>
            @endif
            <div class="rounded-2xl border border-emerald-900/10 bg-white p-5 shadow-sm"><span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-[#1f7a4f]"><x-nova-icon name="icon-nhan-su" class="h-7 w-7"/></span><p class="mt-4 text-base font-bold text-[#0f3d2e]">Tài khoản</p><p class="mt-1 text-sm text-slate-600">Mã nhân sự {{ auth()->user()->novaStaffProfile->staff_code }}</p></div>
        </div>
    </section>
</div>

</div>
