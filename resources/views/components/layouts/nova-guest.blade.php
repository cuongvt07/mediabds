<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOVA Living — Đăng nhập</title>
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

<body class="min-h-screen bg-[#f5f8f6] text-slate-800 max-lg:bg-gradient-to-b max-lg:from-[#14804c] max-lg:via-[#0f5a3a] max-lg:to-[#0a3322]" style="font-family:'Be Vietnam Pro',sans-serif">
    <main class="min-h-screen grid lg:grid-cols-[1fr_1fr]">
        <section class="hidden lg:flex flex-col justify-between bg-[#0f3d2e] px-14 py-12 text-white">
            <a href="{{ route('nova.login') }}" class="inline-flex min-h-14 items-center" aria-label="NOVA Living">
                @if(is_file(public_path('nova-assets/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png')))
                    <img src="{{ asset('nova-assets/thuong_hieu_ui/logo-nova-living-trang-nen-emerald.png') }}" alt="NOVA Living" class="h-auto w-56 max-w-full object-contain object-left">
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

        <section class="flex min-h-screen flex-col justify-start lg:items-center lg:justify-center lg:px-10 lg:py-10">
            <div class="relative overflow-hidden px-6 pb-20 pt-12 text-center text-white lg:hidden">
                <img src="{{ asset('nova-assets/art/night-city.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-full w-full scale-125 object-cover object-bottom opacity-60 [mask-image:linear-gradient(to_bottom,transparent,black_70%)]">
                <a href="{{ route('nova.login') }}" class="relative inline-flex flex-col items-center" aria-label="NOVA Living">
                    <x-nova-logo :size="104" />
                    <span class="mt-3 text-3xl font-extrabold tracking-[0.12em]">NOVA LIVING</span>
                    <span class="mt-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#E3C565]">Kiến tạo cuộc sống thịnh vượng</span>
                </a>
            </div>
            <div class="relative z-10 w-full max-lg:-mt-8 max-lg:flex-1 max-lg:px-4 lg:max-w-md">
                {{ $slot }}
            </div>
            <img src="{{ asset('nova-assets/art/wave-footer.jpg') }}" alt="" aria-hidden="true" class="mt-auto h-14 w-full object-cover lg:hidden">
        </section>
    </main>
    @livewireScripts
</body>

</html>
