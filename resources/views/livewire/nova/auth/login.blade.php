<div class="relative overflow-hidden rounded-3xl border border-white/70 bg-white/95 p-6 shadow-2xl shadow-emerald-950/10 ring-1 ring-emerald-950/5 backdrop-blur sm:p-10"><span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#0f3d2e] via-[#C9A227] to-[#E3C565]" aria-hidden="true"></span>
    <div class="mb-6 text-center lg:mb-8 lg:text-left">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#C9A227]">Khu vực nhân sự</p>
        <h2 class="mt-2 text-3xl font-semibold text-[#0f3d2e]">Đăng nhập NOVA</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Dùng mã nhân viên và mật khẩu tài khoản của bạn.</p>
    </div>

    <form wire:submit="login" class="space-y-5" autocomplete="on">
        <div>
            <label for="nova-staff-code" class="mb-1.5 block text-sm font-medium text-slate-700">Mã nhân viên</label>
            <div class="relative"><svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.6-3.8 3.3-5.8 7-5.8s6.4 2 7 5.8"/></svg><input id="nova-staff-code" type="text" wire:model="staffCode" autocomplete="username" autocapitalize="characters" required
                class="w-full pl-11 rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"
                placeholder="Nhập mã nhân viên"></div>
            @error('staffCode') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="nova-password" class="mb-1.5 block text-sm font-medium text-slate-700">Mật khẩu</label>
            <div class="relative" x-data="{ show: false }"><svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg><input id="nova-password" :type="show ? 'text' : 'password'" wire:model="password" autocomplete="current-password" required
                class="w-full pl-11 pr-12 rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"
                placeholder="Mật khẩu"><button type="button" @click="show = !show" class="absolute right-1.5 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center text-slate-500" :aria-label="show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/><path x-show="!show" d="M4 4l16 16"/></svg></button></div>
            @error('password') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        @error('credentials')
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
        @enderror

        <button type="submit" wire:loading.attr="disabled" wire:target="login"
            class="flex w-full items-center justify-center rounded-xl bg-[#0f3d2e] px-4 py-3.5 font-semibold text-white shadow-lg shadow-emerald-950/10 transition hover:bg-[#0a3023] focus:outline-none focus:ring-4 focus:ring-emerald-800/20 disabled:cursor-wait disabled:opacity-60">
            <span wire:loading.remove wire:target="login">Đăng nhập</span>
            <span wire:loading wire:target="login">Đang xác minh…</span>
        </button>
    </form>

    <div class="mt-5 text-center"><button type="button" wire:click="toggleReset" class="min-h-11 text-sm font-semibold text-[#0f3d2e] underline decoration-[#C9A227] decoration-2 underline-offset-4">{{ $resetOpen ? 'Quay lại đăng nhập' : 'Quên mật khẩu?' }}</button></div>
    @if($resetOpen)
        <div class="mt-2 rounded-2xl border border-emerald-900/10 bg-emerald-50/60 p-4">
            @if($resetSent)
                <p role="status" class="text-sm leading-6 text-emerald-900">Nếu mã nhân viên hợp lệ, yêu cầu đã được gửi đến quản trị viên. Quản trị viên sẽ liên hệ xác minh danh tính của bạn qua điện thoại trước khi cấp mật khẩu tạm thời. Bạn sẽ phải đổi mật khẩu ngay khi đăng nhập.</p>
            @else
                <form wire:submit="requestReset" class="space-y-3">
                    <label for="nova-reset-code" class="block text-sm font-medium text-slate-700">Mã nhân viên cần đặt lại mật khẩu</label>
                    <input id="nova-reset-code" type="text" wire:model="resetCode" autocomplete="username" maxlength="64" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10" placeholder="Nhập mã nhân viên">
                    @error('resetCode')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" wire:loading.attr="disabled" wire:target="requestReset" class="flex min-h-11 w-full items-center justify-center rounded-xl border border-[#0f3d2e] bg-white px-4 py-3 text-sm font-semibold text-[#0f3d2e] hover:bg-emerald-50">Gửi yêu cầu cho Admin</button>
                    <p class="text-xs leading-5 text-slate-500">Hệ thống không gửi mật khẩu qua email hay tin nhắn. Admin sẽ gọi điện xác minh bạn trước khi xử lý.</p>
                </form>
            @endif
        </div>
    @endif

    <div class="mt-6 flex items-center gap-3 text-xs text-slate-500"><span class="h-px flex-1 bg-slate-200"></span><span>Hoặc liên hệ Admin</span><span class="h-px flex-1 bg-slate-200"></span></div>
    <p class="mt-4 text-center text-xs leading-5 text-slate-500">Tài khoản phải được Admin kích hoạt và có mật khẩu cá nhân. Hãy liên hệ quản trị viên nếu bạn chưa nhận được thông tin đăng nhập.</p>
</div>
