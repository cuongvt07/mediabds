@props(['title' => 'NOVA Living', 'subtitle' => 'Kiến tạo cuộc sống thịnh vượng'])
@php($novaUnreadMobile = auth()->user()->novaNotifications()->whereNull('read_at')->count())
<header class="relative overflow-hidden bg-gradient-to-b from-[#e3f5ec] to-[#d4eee2] lg:hidden">
        <div class="relative flex items-start gap-2 px-3 pb-1 pt-3">
        <a href="{{ route('nova.home') }}" onclick="if (history.length > 1 && document.referrer.startsWith(location.origin)) { event.preventDefault(); history.back(); }" aria-label="Quay lại" class="grid h-10 w-8 shrink-0 place-items-center text-3xl leading-none text-[#0f3d2e]">‹</a>
        <x-nova-logo :size="52" />
        <div class="min-w-0 flex-1 pt-1"><h1 class="text-[17px] font-bold leading-tight text-[#0f3d2e]">{{ $title }}</h1><p class="mt-0.5 text-[11px] leading-4 text-slate-800">{{ $subtitle }}</p></div>
        <a href="{{ route('nova.notifications') }}" aria-label="Thông báo, {{ $novaUnreadMobile }} chưa đọc" class="relative grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white/85 text-[#0f3d2e] shadow"><x-nova-icon name="icon-thong-bao" class="h-6 w-6"/>@if($novaUnreadMobile > 0)<span class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $novaUnreadMobile > 99 ? '99+' : $novaUnreadMobile }}</span>@endif</a>
    </div>
    <img src="{{ asset('nova-assets/art/header-banner.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none relative mt-1 block h-auto w-full">
</header>
