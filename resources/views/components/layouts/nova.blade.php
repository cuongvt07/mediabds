<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'NOVA Living' }} — NOVA Living</title>
    <link rel="manifest" href="{{ asset('nova.webmanifest') }}">
    @if(is_file(public_path('nova/thuong_hieu_ui/favicon-64.png')))<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('nova/thuong_hieu_ui/favicon-64.png') }}">@endif
    @if(is_file(public_path('nova/thuong_hieu_ui/favicon-192.png')))<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('nova/thuong_hieu_ui/favicon-192.png') }}">@endif
    @if(is_file(public_path('nova/thuong_hieu_ui/logo-nova-avatar-tron.png')))<link rel="apple-touch-icon" href="{{ asset('nova/thuong_hieu_ui/logo-nova-avatar-tron.png') }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="nova-ui min-h-screen bg-[#f5f8f6] text-slate-800 antialiased" style="font-family:'Be Vietnam Pro',sans-serif">
    <div class="min-h-screen lg:flex" x-data="{ collapsed: localStorage.getItem('nova-sidebar-collapsed') === '1', toggle() { this.collapsed = !this.collapsed; localStorage.setItem('nova-sidebar-collapsed', this.collapsed ? '1' : '0') } }" :style="'--nova-sidebar-width:' + (collapsed ? '76px' : '288px')">
        <aside class="hidden shrink-0 flex-col bg-[#0f3d2e] text-white transition-[width] duration-200 lg:fixed lg:inset-y-0 lg:flex lg:w-[var(--nova-sidebar-width)]">
            <a href="{{ route('nova.home') }}" class="flex min-h-[76px] items-center justify-center border-b border-white/10 px-4 py-5" :class="collapsed ? 'px-2' : 'lg:justify-start lg:px-7'" aria-label="NOVA Living">
                <span x-show="collapsed" x-cloak class="grid h-10 w-10 place-items-center rounded-xl border border-[#E3C565]/50 text-sm font-bold text-[#E3C565]">N</span>
                @if(is_file(public_path('nova/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png')))
                    <img x-show="!collapsed" x-cloak src="{{ asset('nova/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png') }}" alt="NOVA Living" class="h-auto w-52 max-w-full object-contain object-left">
                @else
                    <span x-show="!collapsed" x-cloak class="text-lg font-semibold tracking-[0.16em]">NOVA <span class="text-[#E3C565]">LIVING</span></span>
                @endif
            </a>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" :class="collapsed ? 'px-2' : 'lg:px-4'" aria-label="Điều hướng chính">
                @php($novaNavItems = [
                    ['label' => 'Tổng quan', 'route' => 'nova.home', 'icon' => 'icon-tong-quan'],
                    ['label' => 'Nhân sự', 'route' => auth()->user()->hasNovaRole(['admin']) ? 'nova.staff' : null, 'icon' => 'icon-nhan-su'],
                    ['label' => 'Nguồn hàng', 'route' => auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']) ? 'nova.listings' : null, 'icon' => 'icon-nguon-hang'],
                    ['label' => 'Định giá', 'route' => auth()->user()->hasNovaRole(['admin', 'team_lead_expert', 'expert']) ? 'nova.valuations' : null, 'icon' => 'icon-dinh-gia'],
                    ['label' => 'Kho bất động sản', 'route' => 'nova.inventory', 'icon' => 'icon-kho-bds'],
                    ['label' => 'Khách hàng', 'route' => 'nova.customers', 'icon' => 'icon-crm-khach-hang'],
                    ['label' => 'Ghép khách', 'route' => 'nova.matches', 'icon' => 'icon-ghep-khach'],
                    ['label' => 'Marketing', 'route' => 'nova.marketing', 'icon' => 'icon-ai-marketing'],
                    ['label' => 'Công việc/lịch hẹn', 'route' => 'nova.tasks', 'icon' => 'icon-cong-viec-lich'],
                    ['label' => 'Nhắc việc', 'route' => 'nova.reminders', 'icon' => 'icon-thong-bao'],
                    ['label' => 'Thông báo', 'route' => 'nova.notifications', 'icon' => 'icon-thong-bao'],
                    ['label' => 'Giao dịch & hoa hồng', 'route' => auth()->user()->hasNovaRole(['admin']) ? 'nova.transactions' : null, 'icon' => 'icon-hoa-hong-tai-chinh'],
                    ['label' => 'Báo cáo điều hành', 'route' => 'nova.reports', 'icon' => 'icon-bao-cao'],
                    ['label' => 'Nhật ký kiểm toán', 'route' => auth()->user()->hasNovaRole(['admin']) ? 'nova.audit' : null, 'icon' => 'icon-bao-mat'],
                ])
                @foreach($novaNavItems as $item)
                    @php($iconPath = 'nova/thuong_hieu_ui/icons_svg/' . $item['icon'] . '.svg')
                    @if($item['route'])
                        <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs($item['route']) ? 'bg-white/10 text-white' : 'text-emerald-50/90 hover:bg-white/10 hover:text-white' }}" :class="collapsed ? 'justify-center px-2' : 'lg:px-4'">
                            <x-nova-icon :name="$item['icon']" />
                            <span x-show="!collapsed" x-cloak>{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm text-emerald-50/80" title="{{ $item['label'] }}" :class="collapsed ? 'justify-center px-2' : 'lg:px-4'">
                            <x-nova-icon :name="$item['icon']" />
                            <span class="flex-1" x-show="!collapsed" x-cloak>{{ $item['label'] }}</span><span x-show="!collapsed" x-cloak class="text-[9px] uppercase tracking-wide text-[#E3C565]">{{ in_array($item['label'], ['Nhân sự', 'Nhật ký kiểm toán', 'Giao dịch & hoa hồng'], true) ? 'Chỉ Admin' : 'Đang triển khai' }}</span>
                        </span>
                    @endif
                @endforeach
            </nav>
            <div class="border-t border-white/10 px-4 py-4" :class="collapsed ? 'text-center' : 'lg:px-6'">
                <p class="truncate text-sm font-medium" x-show="!collapsed" x-cloak>{{ auth()->user()->name }}</p>
                <p class="mt-1 text-xs text-emerald-50/60" x-show="!collapsed" x-cloak>{{ auth()->user()->novaStaffProfile->staff_code }}</p>
            <form method="POST" action="{{ route('nova.logout') }}" class="mt-4">@csrf
                    <button class="text-sm font-medium text-[#E3C565] hover:text-white" :title="collapsed ? 'Đăng xuất' : ''"><span x-show="collapsed">↪</span><span x-show="!collapsed" x-cloak>Đăng xuất</span></button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1 pb-20 lg:ml-[var(--nova-sidebar-width)] lg:pb-0">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 px-5 py-4 backdrop-blur sm:px-8">
                <div class="flex items-center justify-between">
                    <button type="button" @click="toggle()" class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-lg font-semibold text-[#0f3d2e] hover:bg-emerald-50 lg:grid" :aria-expanded="String(!collapsed)" :aria-label="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'" :title="collapsed ? 'Mở rộng menu' : 'Thu gọn menu'"><span x-text="collapsed ? '›' : '‹'"></span></button>
                    <div>
                        @if(is_file(public_path('nova/thuong_hieu_ui/logo-nova-living-ngang.png')))
                            <img src="{{ asset('nova/thuong_hieu_ui/logo-nova-living-ngang.png') }}" alt="NOVA Living" class="mb-1 h-auto w-32 object-contain object-left">
                        @else
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#C9A227]">NOVA Living</p>
                        @endif
                        <h1 class="mt-1 text-xl font-semibold text-[#0f3d2e]">{{ $title ?? 'Tổng quan' }}</h1>
                    </div>
            <div class="flex items-center gap-3">
                @php($novaUnreadNotifications = auth()->user()->novaNotifications()->whereNull('read_at')->count())
                <a href="{{ route('nova.notifications') }}" aria-label="Thông báo, {{ $novaUnreadNotifications }} chưa đọc" class="relative inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 px-3 text-sm font-semibold text-[#0f3d2e] hover:bg-emerald-50">
                    <x-nova-icon name="icon-thong-bao" class="h-5 w-5"/><span class="hidden sm:inline">Thông báo</span>
                    @if($novaUnreadNotifications > 0)<span class="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $novaUnreadNotifications > 99 ? '99+' : $novaUnreadNotifications }}</span>@endif
                </a>
            <div class="text-right lg:hidden">
                        <p class="max-w-40 truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-500">{{ auth()->user()->novaStaffProfile->staff_code }}</p>
                    </div>
                </div>
            </header>
            <main class="p-4 sm:p-6">{{ $slot }}</main>
        </div>

                <nav class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around gap-1 border-t border-slate-200 bg-white/95 px-1 py-2 backdrop-blur lg:hidden" aria-label="Điều hướng nhanh">
            <a href="{{ route('nova.home') }}" @if(request()->routeIs('nova.home')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.home') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-tong-quan" class="h-5 w-5"/><span>Tổng quan</span></a>
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']))<a href="{{ route('nova.listings') }}" @if(request()->routeIs('nova.listings')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.listings') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-nguon-hang" class="h-5 w-5"/><span>Nguồn hàng</span></a>@endif
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']))<a href="{{ route('nova.inventory') }}" @if(request()->routeIs('nova.inventory')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.inventory') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-kho-bds" class="h-5 w-5"/><span>Kho BĐS</span></a>@endif
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']))<a href="{{ route('nova.customers') }}" @if(request()->routeIs('nova.customers')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.customers') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-crm-khach-hang" class="h-5 w-5"/><span>Khách hàng</span></a>
            <a href="{{ route('nova.tasks') }}" @if(request()->routeIs('nova.tasks')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-0.5 py-1.5 text-center text-[10px] font-semibold {{ request()->routeIs('nova.tasks') ? 'text-[#0f3d2e]' : 'text-slate-500' }}"><x-nova-icon name="icon-cong-viec-lich" class="h-5 w-5"/><span>Việc</span></a>@endif
            <form method="POST" action="{{ route('nova.logout') }}" class="min-w-0 flex-1">@csrf<button class="flex w-full flex-col items-center gap-1 px-0.5 py-1.5 text-center text-[10px] font-medium text-slate-500"><x-nova-icon name="icon-dang-xuat" class="h-5 w-5"/><span>Thoát</span></button></form>
        </nav>
    </div>
    @livewireScripts
</body>

</html>
