<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'NOVA Living' }} — NOVA Living</title>
    <link rel="manifest" href="{{ asset('nova.webmanifest') }}">
    @if(is_file(public_path('nova-assets/thuong_hieu_ui/favicon-64.png')))<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('nova-assets/thuong_hieu_ui/favicon-64.png') }}">@endif
    @if(is_file(public_path('nova-assets/thuong_hieu_ui/favicon-192.png')))<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('nova-assets/thuong_hieu_ui/favicon-192.png') }}">@endif
    @if(is_file(public_path('nova-assets/thuong_hieu_ui/logo-nova-avatar-tron.png')))<link rel="apple-touch-icon" href="{{ asset('nova-assets/thuong_hieu_ui/logo-nova-avatar-tron.png') }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="nova-ui min-h-screen bg-[#f5f8f6] text-slate-800 antialiased" style="font-family:'Be Vietnam Pro',sans-serif">
    <div class="min-h-screen lg:flex" x-data="{ collapsed: localStorage.getItem('nova-sidebar-collapsed') === '1', mobileMenu: false, toggle() { this.collapsed = !this.collapsed; localStorage.setItem('nova-sidebar-collapsed', this.collapsed ? '1' : '0') } }" :style="'--nova-sidebar-width:' + (collapsed ? '76px' : '288px')">
        <aside class="hidden shrink-0 flex-col bg-[#0f3d2e] text-white transition-[width] duration-200 lg:fixed lg:inset-y-0 lg:flex lg:w-[var(--nova-sidebar-width)]">
            <a href="{{ route('nova.home') }}" class="flex min-h-[76px] items-center justify-center border-b border-white/10 px-4 py-5" :class="collapsed ? 'px-2' : 'lg:justify-start lg:px-7'" aria-label="NOVA Living">
                <span x-show="collapsed" x-cloak class="grid h-10 w-10 place-items-center rounded-xl border border-[#E3C565]/50 text-sm font-bold text-[#E3C565]">N</span>
                @if(is_file(public_path('nova-assets/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png')))
                    <img x-show="!collapsed" x-cloak src="{{ asset('nova-assets/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png') }}" alt="NOVA Living" class="h-auto w-52 max-w-full object-contain object-left">
                @else
                    <span x-show="!collapsed" x-cloak class="text-lg font-semibold tracking-[0.16em]">NOVA <span class="text-[#E3C565]">LIVING</span></span>
                @endif
            </a>
            @php($novaNavGroups = [
                ['id' => 'overview', 'label' => 'Tổng quan', 'icon' => 'icon-tong-quan', 'items' => [
                    ['label' => 'Bảng điều hành', 'route' => 'nova.home', 'icon' => 'icon-tong-quan'],
                ]],
                ['id' => 'property', 'label' => 'Bất động sản', 'icon' => 'icon-kho-bds', 'items' => [
                    ['label' => 'Nguồn hàng', 'route' => auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']) ? 'nova.listings' : null, 'icon' => 'icon-nguon-hang'],
                    ['label' => 'Kho bất động sản', 'route' => 'nova.inventory', 'icon' => 'icon-kho-bds'],
                    ['label' => 'Định giá', 'route' => auth()->user()->hasNovaRole(['admin', 'team_lead_expert', 'expert']) ? 'nova.valuations' : null, 'icon' => 'icon-dinh-gia'],
                ]],
                ['id' => 'crm', 'label' => 'CRM & khách hàng', 'icon' => 'icon-crm-khach-hang', 'items' => [
                    ['label' => 'Khách hàng', 'route' => 'nova.customers', 'icon' => 'icon-crm-khach-hang'],
                    ['label' => 'Ghép khách với kho', 'route' => 'nova.matches', 'icon' => 'icon-ghep-khach'],
                ]],
                ['id' => 'work', 'label' => 'Công việc', 'icon' => 'icon-cong-viec-lich', 'items' => [
                    ['label' => 'Công việc & lịch hẹn', 'route' => 'nova.tasks', 'icon' => 'icon-cong-viec-lich'],
                    ['label' => 'Nhắc việc', 'route' => 'nova.reminders', 'icon' => 'icon-thong-bao'],
                    ['label' => 'Thông báo', 'route' => 'nova.notifications', 'icon' => 'icon-thong-bao'],
                    ['label' => 'Marketing', 'route' => 'nova.marketing', 'icon' => 'icon-ai-marketing'],
                ]],
                ['id' => 'me', 'label' => 'Cá nhân & đội nhóm', 'icon' => 'icon-nhan-su', 'items' => [
                    ['label' => 'Hồ sơ cá nhân', 'route' => 'nova.profile', 'icon' => 'icon-nhan-su'],
                    ['label' => 'Đội nhóm', 'route' => 'nova.team', 'icon' => 'icon-nhan-su'],
                ]],
                ['id' => 'admin', 'label' => 'Quản trị & báo cáo', 'icon' => 'icon-bao-cao', 'items' => [
                    ['label' => 'Nhân sự', 'route' => auth()->user()->hasNovaRole(['admin']) ? 'nova.staff' : null, 'icon' => 'icon-nhan-su'],
                    ['label' => 'Giao dịch', 'route' => auth()->user()->hasNovaRole(['admin']) ? 'nova.transactions' : null, 'icon' => 'icon-hoa-hong-tai-chinh'],
                    ['label' => 'Báo cáo điều hành', 'route' => 'nova.reports', 'icon' => 'icon-bao-cao'],
                    ['label' => 'Trung tâm bảo mật', 'route' => auth()->user()->hasNovaRole(['admin']) ? 'nova.security' : null, 'icon' => 'icon-bao-mat'],
                    ['label' => 'Nhật ký kiểm toán', 'route' => auth()->user()->hasNovaRole(['admin']) ? 'nova.audit' : null, 'icon' => 'icon-bao-cao'],
                ]],
            ])
            <nav class="nova-nav-scroll flex-1 overflow-y-auto px-3 py-4" :class="collapsed ? 'px-2' : 'lg:px-4'" aria-label="Điều hướng chính">
                @foreach($novaNavGroups as $group)
                    @php($groupIsActive = collect($group['items'])->contains(fn ($item) => $item['route'] && request()->routeIs($item['route'])))
                    <section class="mb-2" x-data="{ open: @js($groupIsActive) }">
                        <button type="button" @click="open = !open" x-show="!collapsed" x-cloak :aria-expanded="String(open)" class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-left text-[11px] font-semibold uppercase tracking-[0.09em] text-emerald-100/70 transition hover:bg-white/5 hover:text-white">
                            <x-nova-icon :name="$group['icon']" class="h-4 w-4 opacity-80" />
                            <span class="flex-1">{{ $group['label'] }}</span>
                            <span class="text-xs transition-transform" :class="open ? 'rotate-180' : ''">⌄</span>
                        </button>
                        <div class="space-y-1 pt-1" x-show="collapsed || open" x-cloak>
                            @foreach($group['items'] as $item)
                                @if($item['route'])
                                    <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif class="flex min-h-10 items-center gap-3 rounded-xl px-3 text-[12px] font-medium transition {{ request()->routeIs($item['route']) ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/10' : 'text-emerald-50/85 hover:bg-white/10 hover:text-white' }}" :class="collapsed ? 'justify-center px-2' : 'lg:ml-2 lg:px-3'">
                                        <x-nova-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                                        <span x-show="!collapsed" x-cloak>{{ $item['label'] }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </nav>
            <div class="border-t border-white/10 bg-[#0f3d2e] px-4 py-4" :class="collapsed ? 'text-center' : 'lg:px-6'">
                <p class="truncate text-sm font-medium" x-show="!collapsed" x-cloak>{{ auth()->user()->name }}</p>
                <p class="mt-1 text-xs text-emerald-50/60" x-show="!collapsed" x-cloak>{{ auth()->user()->novaStaffProfile->staff_code }}</p>
            <form method="POST" action="{{ route('nova.logout') }}" class="mt-4">@csrf
                    <button class="text-sm font-medium text-[#E3C565] hover:text-white" :title="collapsed ? 'Đăng xuất' : ''"><span x-show="collapsed">↪</span><span x-show="!collapsed" x-cloak>Đăng xuất</span></button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1 pb-20 lg:ml-[var(--nova-sidebar-width)] lg:pb-0">
            <header class="max-lg:hidden sticky top-0 z-20 overflow-hidden border-b border-emerald-900/10 bg-gradient-to-r from-white via-white/95 to-emerald-50/90 px-3 py-2.5 pr-5 backdrop-blur sm:px-5 sm:pr-8">
                <img src="{{ asset('nova-assets/art/header-banner.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-y-0 right-0 h-full w-[52%] object-cover object-center opacity-35 [mask-image:linear-gradient(to_right,transparent,black_42%)]">
                <div class="relative z-10 flex items-center justify-between gap-3">
                    <button type="button" @click="toggle()" class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-lg font-semibold text-[#0f3d2e] hover:bg-emerald-50 lg:grid" :aria-expanded="String(!collapsed)" :aria-label="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'" :title="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'"><span x-text="collapsed ? '›' : '‹'"></span></button>
                    <h1 class="min-w-0 flex-1 truncate text-base font-semibold text-[#0f3d2e] sm:text-lg">{{ $title ?? 'NOVA Living' }}</h1>
            <div class="flex items-center gap-3">
                @php($novaUnreadNotifications = auth()->user()->novaNotifications()->whereNull('read_at')->count())
                <a href="{{ route('nova.notifications') }}" aria-label="Thông báo, {{ $novaUnreadNotifications }} chưa đọc" class="relative inline-flex min-h-11 items-center gap-2 rounded-xl border border-emerald-900/10 bg-white/90 px-3 text-sm font-semibold text-[#0f3d2e] shadow-sm backdrop-blur hover:bg-white">
                    <x-nova-icon name="icon-thong-bao" class="h-5 w-5"/><span class="hidden sm:inline">Thông báo</span>
                    @if($novaUnreadNotifications > 0)<span class="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $novaUnreadNotifications > 99 ? '99+' : $novaUnreadNotifications }}</span>@endif
                </a>
                @php($novaChipProfile = auth()->user()->novaStaffProfile)
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="String(open)" aria-haspopup="menu" class="flex min-h-11 items-center gap-2 rounded-xl border border-emerald-900/10 bg-white/90 px-2.5 text-left shadow-sm hover:bg-white">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#0f3d2e] text-xs font-bold text-white" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim(auth()->user()->name) ?: 'N', 0, 1)) }}</span>
                        <span class="hidden min-w-0 md:block"><span class="block max-w-40 truncate text-[13px] font-semibold leading-tight text-[#0f3d2e]">{{ auth()->user()->name }}</span><span class="block text-[11px] leading-tight text-slate-500">{{ \App\Livewire\Nova\ProfileDesk::ROLE_LABELS[$novaChipProfile?->nova_role] ?? '' }}</span></span>
                        <span class="text-xs text-slate-500" aria-hidden="true">▾</span>
                    </button>
                    <div x-show="open" x-cloak role="menu" class="absolute right-0 top-full z-30 mt-2 w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
                        <p class="px-3 pb-2 pt-1 text-xs text-slate-500">{{ $novaChipProfile?->staff_code }}</p>
                        <a role="menuitem" href="{{ route('nova.profile') }}" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-semibold text-[#0f3d2e] hover:bg-emerald-50">Hồ sơ cá nhân</a>
                        <form method="POST" action="{{ route('nova.logout') }}">@csrf<button role="menuitem" class="flex min-h-11 w-full items-center rounded-xl px-3 text-left text-sm font-semibold text-rose-700 hover:bg-rose-50">Đăng xuất</button></form>
                    </div>
                </div>
                </div>
            </header>
            @unless(request()->routeIs('nova.home'))@php($novaSubtitles = ['nova.listings' => 'Kết nối nguồn hàng – Tạo giá trị bền vững', 'nova.inventory' => 'Kho sản phẩm đã xác minh và duyệt giá', 'nova.customers' => 'Kết nối khách hàng – Tối ưu cơ hội giao dịch', 'nova.matches' => 'Kết nối nhanh chóng – Hiệu quả tối đa', 'nova.tasks' => 'Quản lý công việc hiệu quả – Kết nối thành công', 'nova.reminders' => 'Không bỏ lỡ việc đến hạn', 'nova.valuations' => 'Định giá có căn cứ – Minh bạch', 'nova.marketing' => 'Soạn và theo dõi nội dung đăng bán', 'nova.reports' => 'Số liệu điều hành trong phạm vi được giao', 'nova.notifications' => 'Cập nhật mới nhất dành cho bạn'])<x-nova-mobile-header :title="$title ?? 'NOVA Living'" :subtitle="collect($novaSubtitles)->first(fn ($v, $k) => request()->routeIs($k)) ?? 'Kiến tạo cuộc sống thịnh vượng'" />@endunless
            <main class="p-3 sm:p-4 lg:p-5">{{ $slot }}</main>
        </div>

        <nav class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around gap-1 border-t border-slate-200 bg-white/95 px-1 py-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-[0_-6px_20px_rgba(15,61,46,0.06)] backdrop-blur lg:hidden" aria-label="Điều hướng nhanh">
            <a href="{{ route('nova.home') }}" @if(request()->routeIs('nova.home')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.home') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-tong-quan" class="h-5 w-5"/><span>Tổng quan</span></a>
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']))<a href="{{ route('nova.listings') }}" @if(request()->routeIs('nova.listings', 'nova.valuations')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.listings', 'nova.valuations') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-nguon-hang" class="h-5 w-5"/><span>Nguồn hàng</span></a>@endif
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']))<a href="{{ route('nova.inventory') }}" @if(request()->routeIs('nova.inventory')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.inventory') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-kho-bds" class="h-5 w-5"/><span>Kho BĐS</span></a>@endif
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']))<a href="{{ route('nova.customers') }}" @if(request()->routeIs('nova.customers')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.customers') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-crm-khach-hang" class="h-5 w-5"/><span>Khách hàng</span></a>
            <a href="{{ route('nova.tasks') }}" @if(request()->routeIs('nova.tasks')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.tasks') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-cong-viec-lich" class="h-5 w-5"/><span>Việc</span></a>@endif
            <button type="button" @click="mobileMenu = !mobileMenu" :aria-expanded="String(mobileMenu)" class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold text-slate-500" :class="mobileMenu ? 'text-[#0f3d2e]' : ''"><span class="grid h-5 w-5 place-items-center text-lg font-bold leading-none tracking-tighter">···</span><span>Tất cả</span></button>
        </nav>
        <div x-show="mobileMenu" x-cloak @keydown.escape.window="mobileMenu = false" class="fixed inset-0 z-50 overflow-y-auto bg-gradient-to-b from-emerald-50 via-white to-emerald-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Tất cả chức năng">
            <div class="flex items-center gap-3 px-4 pb-3 pt-4">
                <x-nova-logo :size="56" />
                <div class="min-w-0 flex-1"><p class="text-xl font-bold leading-tight text-[#0f3d2e]">NOVA Living</p><p class="text-[10px] font-semibold uppercase tracking-wide text-slate-600">Kiến tạo cuộc sống thịnh vượng</p></div>
                <button type="button" @click="mobileMenu = false" aria-label="Đóng menu" class="grid h-11 w-11 place-items-center rounded-full text-2xl text-slate-700">×</button>
            </div>
            <section class="mx-3 mb-6 rounded-3xl bg-white p-4 shadow-lg shadow-emerald-950/5">
                <div class="mb-3 flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2"><x-nova-icon name="icon-tong-quan" class="h-6 w-6 text-[#1f7a4f]"/><div><p class="text-base font-bold text-[#0f3d2e]">Tất cả chức năng</p><p class="mt-0.5 text-xs text-slate-600">{{ auth()->user()->name }} · {{ auth()->user()->novaStaffProfile->staff_code }}</p></div></div>
                    <button type="button" @click="mobileMenu = false" aria-label="Đóng" class="grid h-9 w-9 place-items-center rounded-full bg-slate-100 text-lg text-slate-600">×</button>
                </div>
                <nav class="space-y-2.5" aria-label="Điều hướng đầy đủ">
                    @foreach($novaNavGroups as $group)
                        @php($groupIsActive = collect($group['items'])->contains(fn ($item) => $item['route'] && request()->routeIs($item['route'])))
                        @php($availableItems = array_values(array_filter($group['items'], fn ($item) => $item['route'])))
                        @if(count($availableItems))
                            <section x-data="{ open: @js($groupIsActive) }" class="overflow-hidden rounded-2xl border border-slate-100 shadow-sm" :class="open ? 'bg-emerald-50/70' : 'bg-white'">
                                <button type="button" @click="open = !open" :aria-expanded="String(open)" class="flex min-h-14 w-full items-center gap-3 px-3 text-left text-base font-semibold text-slate-800"><span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-100/70 text-[#1f7a4f]"><x-nova-icon :name="$group['icon']" class="h-5 w-5"/></span><span class="flex-1">{{ $group['label'] }}</span><span class="text-xl text-slate-500 transition-transform" :class="open ? 'rotate-90' : ''" aria-hidden="true">›</span></button>
                                <div x-show="open" x-cloak class="grid grid-cols-2 gap-2 px-3 pb-3">
                                    @foreach($availableItems as $item)
                                        <a href="{{ route($item['route']) }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif class="flex min-h-11 items-center gap-2 rounded-xl px-2.5 text-xs font-medium {{ request()->routeIs($item['route']) ? 'bg-white text-[#0f3d2e] ring-1 ring-emerald-300' : 'bg-white/80 text-slate-700 ring-1 ring-slate-100' }}"><x-nova-icon :name="$item['icon']" class="h-4 w-4 shrink-0 text-[#1f7a4f]"/><span>{{ $item['label'] }}</span></a>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach
                </nav>
                <form method="POST" action="{{ route('nova.logout') }}" class="mt-4">@csrf<button class="flex min-h-14 w-full items-center gap-3 rounded-2xl bg-emerald-50 px-3 text-left text-base font-semibold text-[#0f3d2e]"><span class="grid h-10 w-10 place-items-center rounded-xl bg-white text-[#1f7a4f]"><x-nova-icon name="icon-dang-xuat" class="h-5 w-5"/></span><span class="flex-1">Đăng xuất</span><span class="text-xl text-slate-500" aria-hidden="true">›</span></button></form>
            </section>
            <img src="{{ asset('nova-assets/art/skyline.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none block h-28 w-full object-cover opacity-90">
        </div>
    </div>
    <style>[x-cloak]{display:none!important}nav[aria-label="Điều hướng nhanh"] a[aria-current=page]{position:relative}nav[aria-label="Điều hướng nhanh"] a[aria-current=page]::after{content:"";position:absolute;left:25%;right:25%;bottom:-6px;height:3px;border-radius:3px;background:#1f7a4f}.nova-nav-scroll{scrollbar-width:none}.nova-nav-scroll::-webkit-scrollbar{display:none}</style>
    @livewireScripts
</body>

</html>
