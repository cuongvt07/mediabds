<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOVA Living — Đăng nhập</title>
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

<body class="min-h-screen bg-[#f5f8f6] text-slate-800" style="font-family:'Be Vietnam Pro',sans-serif">
    <main class="min-h-screen grid lg:grid-cols-[1fr_1fr]">
        <section class="hidden lg:flex flex-col justify-between bg-[#0f3d2e] px-14 py-12 text-white">
            <a href="{{ route('nova.login') }}" class="inline-flex min-h-14 items-center" aria-label="NOVA Living">
                @if(is_file(public_path('nova/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png')))
                    <img src="{{ asset('nova/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png') }}" alt="NOVA Living" class="h-auto w-56 max-w-full object-contain object-left">
                @else
                    <span class="text-xl font-semibold tracking-[0.18em]">NOVA <span class="text-[#E3C565]">LIVING</span></span>
                @endif
            </a>
            <div class="max-w-lg">
                <p class="mb-4 text-xs font-semibold uppercase tracking-[0.28em] text-[#E3C565]">Hệ thống vận hành bất động sản</p>
                <h1 class="text-5xl font-semibold leading-tight">Kiến tạo cuộc sống thịnh vượng.</h1>
                <p class="mt-6 max-w-md text-base leading-7 text-emerald-50/80">Đăng nhập bằng mã nhân viên để làm việc theo đúng vai trò và phạm vi được giao.</p>
            </div>
            <p class="text-xs text-emerald-50/60">KIẾN TẠO CUỘC SỐNG THỊNH VƯỢNG</p>
        </section>

        <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-10">
            <div class="w-full max-w-md">
                <a href="{{ route('nova.login') }}" class="mb-10 flex min-h-12 items-center justify-center lg:hidden" aria-label="NOVA Living">
                    @if(is_file(public_path('nova/thuong_hieu_ui/logo-nova-living-ngang.png')))
                        <img src="{{ asset('nova/thuong_hieu_ui/logo-nova-living-ngang.png') }}" alt="NOVA Living" class="h-auto w-48 max-w-full object-contain">
                    @else
                        <span class="text-lg font-semibold tracking-[0.16em] text-[#0f3d2e]">NOVA <span class="text-[#C9A227]">LIVING</span></span>
                    @endif
                </a>
                {{ $slot }}
            </div>
        </section>
    </main>
    @livewireScripts
</body>

</html>
