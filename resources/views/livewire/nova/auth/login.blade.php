<div class="rounded-3xl border border-emerald-950/10 bg-white p-7 shadow-xl shadow-emerald-950/5 sm:p-10">
    <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#C9A227]">Khu vực nhân sự</p>
        <h2 class="mt-2 text-3xl font-semibold text-[#0f3d2e]">Đăng nhập NOVA</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Dùng mã nhân viên và mật khẩu tài khoản của bạn.</p>
    </div>

    <form wire:submit="login" class="space-y-5" autocomplete="on">
        <div>
            <label for="nova-staff-code" class="mb-1.5 block text-sm font-medium text-slate-700">Mã nhân viên</label>
            <input id="nova-staff-code" type="text" wire:model="staffCode" autocomplete="username" autocapitalize="characters" required
                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"
                placeholder="Nhập mã nhân viên">
            @error('staffCode') <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="nova-password" class="mb-1.5 block text-sm font-medium text-slate-700">Mật khẩu</label>
            <input id="nova-password" type="password" wire:model="password" autocomplete="current-password" required
                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"
                placeholder="Mật khẩu">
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

    <p class="mt-6 border-t border-slate-100 pt-5 text-xs leading-5 text-slate-500">Tài khoản phải được Admin kích hoạt và có mật khẩu cá nhân. Hãy liên hệ quản trị viên nếu bạn chưa nhận được thông tin đăng nhập.</p>
</div>
