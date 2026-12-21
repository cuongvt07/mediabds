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

<body class="min-h-screen bg-[#eef4f0] text-slate-800 max-lg:bg-gradient-to-b max-lg:from-[#14804c] max-lg:via-[#0f5a3a] max-lg:to-[#0a3322]" style="font-family:'Be Vietnam Pro',sans-serif">
    <main class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <section class="relative hidden overflow-hidden bg-[#0a3322] text-white lg:flex lg:flex-col lg:px-14 lg:py-12">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[#0d4a33] via-[#0a3a28] to-[#062417]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-24 -top-24 h-[28rem] w-[28rem] rounded-full bg-[#C9A227]/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-32 top-1/3 h-96 w-96 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 opacity-[0.07] [background-image:radial-gradient(circle_at_1px_1px,#fff_1px,transparent_0)] [background-size:26px_26px]" aria-hidden="true"></div>
            <img src="{{ asset('nova-assets/art/night-city.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 w-full object-cover object-bottom opacity-80 [mask-image:linear-gradient(to_bottom,transparent,black_55%)]">
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-[#062417] to-transparent" aria-hidden="true"></div>

            <a href="{{ route('nova.login') }}" class="relative inline-flex min-h-14 items-center gap-4" aria-label="NOVA Living">
                <x-nova-logo :size="64" />
                <span class="flex flex-col leading-tight"><span class="text-2xl font-extrabold tracking-[0.14em]">NOVA LIVING</span><span class="mt-0.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-[#E3C565]">Kiến tạo cuộc sống thịnh vượng</span></span>
            </a>

            <div class="relative my-auto max-w-xl py-8">
                <p class="mb-4 inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.28em] text-[#E3C565]"><span class="h-px w-8 bg-[#E3C565]"></span>Hệ thống vận hành bất động sản</p>
                <h1 class="text-4xl font-semibold leading-[1.15] xl:text-5xl 2xl:text-6xl">Kiến tạo cuộc sống <span class="bg-gradient-to-r from-[#F3D77A] to-[#C9A227] bg-clip-text text-transparent">thịnh vượng.</span></h1>
                <p class="mt-6 max-w-md text-base leading-7 text-emerald-50/80 [@media(max-height:760px)]:mt-4">Đăng nhập bằng mã nhân viên để làm việc theo đúng vai trò và phạm vi được giao.</p>
                <ul class="mt-9 grid gap-3 text-sm text-emerald-50/90 [@media(max-height:760px)]:hidden">
                    @foreach([
                        ['M12 3 4 6v6c0 4.5 3.2 8 8 9 4.8-1 8-4.5 8-9V6l-8-3Z', 'Phân quyền theo vai trò', 'Mỗi người chỉ thấy dữ liệu trong phạm vi được giao.'],
                        ['M4 6h16M4 12h16M4 18h10', 'Mọi truy cập nhạy cảm đều được ghi nhật ký', 'Thông tin chủ nhà chỉ xem được khi có quyền và có lý do.'],
                        ['M12 8v4l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'Tự động khóa khi thử sai nhiều lần', 'Bảo vệ tài khoản trước việc dò mật khẩu.'],
                    ] as [$path, $title, $text])
                        <li class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 backdrop-blur-sm">
                            <span class="mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#C9A227]/20 text-[#E3C565]"><svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg></span>
                            <span><span class="block font-semibold text-white">{{ $title }}</span><span class="block text-emerald-50/70">{{ $text }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <p class="relative text-xs tracking-wider text-emerald-50/60 [@media(max-height:760px)]:hidden">KIẾN TẠO CUỘC SỐNG THỊNH VƯỢNG</p>
        </section>

        <section class="relative flex min-h-screen flex-col justify-start overflow-hidden lg:items-center lg:justify-center lg:px-10 lg:py-10">
            <div class="pointer-events-none absolute inset-0 hidden bg-gradient-to-br from-[#f7faf8] via-[#eaf3ee] to-[#dcebe3] lg:block" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-20 -top-20 hidden h-80 w-80 rounded-full bg-[#C9A227]/15 blur-3xl lg:block" aria-hidden="true"></div>
            <img src="{{ asset('nova-assets/art/skyline.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 hidden h-auto w-full object-cover opacity-50 mix-blend-multiply [mask-image:linear-gradient(to_bottom,transparent,black_45%)] lg:block">

            <div class="relative overflow-hidden px-6 pb-20 pt-12 text-center text-white lg:hidden">
                <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-[#C9A227]/25 blur-3xl" aria-hidden="true"></div>
                <img src="{{ asset('nova-assets/art/night-city.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-full w-full scale-125 object-cover object-bottom opacity-60 [mask-image:linear-gradient(to_bottom,transparent,black_70%)]">
                <a href="{{ route('nova.login') }}" class="relative inline-flex flex-col items-center" aria-label="NOVA Living">
                    <x-nova-logo :size="104" />
                    <span class="mt-3 text-3xl font-extrabold tracking-[0.12em]">NOVA LIVING</span>
                    <span class="mt-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#E3C565]">Kiến tạo cuộc sống thịnh vượng</span>
                </a>
            </div>
            <div class="relative z-10 w-full max-lg:-mt-8 max-lg:flex-1 max-lg:px-4 lg:max-w-md">
                {{ $slot }}
                <p class="mt-5 hidden text-center text-xs text-slate-500 lg:block">© NOVA Living · Khu vực dành riêng cho nhân sự được cấp quyền</p>
            </div>
            <img src="{{ asset('nova-assets/art/wave-footer.jpg') }}" alt="" aria-hidden="true" class="relative mt-auto h-14 w-full object-cover lg:hidden">
        </section>
    </main>
    @livewireScripts
</body>

</html>
