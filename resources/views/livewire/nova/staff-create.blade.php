<section class="mx-auto max-w-4xl space-y-6">
    <a href="{{ route('nova.staff') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">← Quay lại quản trị nhân sự</a>

    <div class="rounded-3xl border border-emerald-950/10 bg-white p-5 shadow-sm sm:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-[#C9A227]">Tạo hồ sơ NOVA</p><h2 class="mt-2 text-2xl font-semibold text-[#0f3d2e]">Thêm nhân sự mới</h2><p class="mt-2 text-sm text-slate-500">Hoàn tất lần lượt bốn bước để cấp vai trò và quyền truy cập.</p></div>
            <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-[#0f3d2e]">Bước {{ $step }} / 4</span>
        </div>

        <ol class="mt-7 grid grid-cols-4 gap-2" aria-label="Các bước tạo nhân sự">
            @foreach(['Thông tin', 'Chức danh', 'Tổ chức', 'Xác nhận'] as $index => $label)
                @php($stepNumber = $index + 1)
                <li class="min-w-0"><div class="h-1.5 rounded-full {{ $step >= $stepNumber ? 'bg-[#C9A227]' : 'bg-slate-200' }}"></div><p class="mt-2 truncate text-[10px] font-medium sm:text-xs {{ $step === $stepNumber ? 'text-[#0f3d2e]' : 'text-slate-400' }}">{{ $stepNumber }}. {{ $label }}</p></li>
            @endforeach
        </ol>

        @if($step === 1)
            <div class="mt-8 space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="staff-name" class="mb-1.5 block text-sm font-medium text-slate-700">Họ và tên</label><input id="staff-name" type="text" wire:model="name" autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10" placeholder="Nguyễn Văn An">@error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="staff-phone" class="mb-1.5 block text-sm font-medium text-slate-700">Số điện thoại</label><input id="staff-phone" type="tel" wire:model.live.debounce.300ms="phone" autocomplete="tel" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10" placeholder="09xx xxx xxx">@error('phone')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label for="staff-email" class="mb-1.5 block text-sm font-medium text-slate-700">Email <span class="font-normal text-slate-400">(không bắt buộc)</span></label><input id="staff-email" type="email" wire:model="email" autocomplete="email" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10" placeholder="email@congty.vn">@error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                </div>

                @if($existingUser)
                    @if($existingUser->novaStaffProfile)
                        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Tài khoản này đã được liên kết với hồ sơ NOVA.</div>
                    @else
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3"><p class="text-sm font-semibold text-emerald-900">Đã tìm thấy tài khoản hiện có</p><p class="mt-1 text-sm text-emerald-800">Hồ sơ NOVA sẽ liên kết với tài khoản {{ $existingUser->name }}. Mật khẩu hiện tại của tài khoản được giữ nguyên.</p></div>
                        @if($existingUserNeedsPasswordSetup)<div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-950">Tài khoản đang dùng mật khẩu mặc định và chưa thể đăng nhập NOVA. Tạo hồ sơ ở trạng thái đào tạo, sau đó quản trị viên có thể đặt mật khẩu riêng bằng lệnh CLI trước khi kích hoạt.</div>@endif
                    @endif
                @else
                    <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 sm:p-5">
                        <p class="text-sm font-semibold text-amber-950">Tài khoản mới</p><p class="mt-1 text-xs leading-5 text-amber-900/80">Mật khẩu tối thiểu 12 ký tự. Chia sẻ mật khẩu ban đầu qua kênh riêng với nhân sự.</p>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div><label for="staff-password" class="mb-1.5 block text-sm font-medium text-slate-700">Mật khẩu ban đầu</label><input id="staff-password" type="password" wire:model="password" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10">@error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                            <div><label for="staff-password-confirm" class="mb-1.5 block text-sm font-medium text-slate-700">Nhập lại mật khẩu</label><input id="staff-password-confirm" type="password" wire:model="password_confirmation" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"></div>
                        </div>
                    </div>
                @endif
            </div>
        @elseif($step === 2)
            <div class="mt-8 space-y-4">
                <div><label for="staff-role" class="mb-1.5 block text-sm font-medium text-slate-700">Chức danh</label><select id="staff-role" wire:model="novaRole" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10">@foreach($roleLabels as $role => $label)<option value="{{ $role }}">{{ $label }}</option>@endforeach</select>@error('novaRole')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                <div class="rounded-xl border border-emerald-100 bg-[#f5f8f6] p-4 text-sm leading-6 text-slate-600">Vai trò quyết định nhánh tổ chức và các thao tác NOVA được phép. Chức danh quản trị toàn hệ thống chỉ tạo bằng quy trình bootstrap ban đầu.</div>
            </div>
        @elseif($step === 3)
            <div class="mt-8 space-y-5">
                @if(in_array($novaRole, ['team_lead_ctv', 'team_lead_expert'], true))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-4"><p class="text-sm font-semibold text-emerald-900">Quản lý trực tiếp</p><p class="mt-1 text-sm text-emerald-800">Nhân sự sẽ báo cáo trực tiếp cho {{ auth()->user()->name }} (ADMIN) trong nhánh {{ $novaRole === 'team_lead_ctv' ? 'CTV' : 'CG' }}.</p></div>
                @elseif(in_array($novaRole, ['ctv', 'expert'], true))
                    <div><label for="staff-manager" class="mb-1.5 block text-sm font-medium text-slate-700">Trưởng nhóm trực tiếp</label><select id="staff-manager" wire:model="managerUserId" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"><option value="">Chưa phân nhóm (chỉ phù hợp trạng thái đào tạo)</option>@foreach($managers as $manager)<option value="{{ $manager->user_id }}">{{ $manager->user?->name }} · {{ $manager->staff_code }}</option>@endforeach</select>@error('managerUserId')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror@if($managers->isEmpty())<p class="mt-2 text-xs text-amber-800">Chưa có trưởng nhóm hoạt động trong nhánh này. Có thể lưu ở trạng thái đào tạo.</p>@endif</div>
                @else
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4"><p class="text-sm font-semibold text-slate-800">Nhân viên tư vấn</p><p class="mt-1 text-sm text-slate-600">Chưa gán vào hai nhánh CTV/CG vì tài liệu chưa quy định nhánh quản lý cho vai trò này.</p></div>
                @endif

                <div><label for="staff-recruiter" class="mb-1.5 block text-sm font-medium text-slate-700">Người tuyển dụng gốc <span class="font-normal text-slate-400">(không bắt buộc)</span></label><select id="staff-recruiter" wire:model="recruiterUserId" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"><option value="">Chưa ghi nhận</option>@foreach($recruiters as $recruiter)<option value="{{ $recruiter->user_id }}">{{ $recruiter->user?->name }} · {{ $recruiter->staff_code }}</option>@endforeach</select>@error('recruiterUserId')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/60 px-4 py-3 text-sm leading-6 text-amber-950">Người tuyển dụng gốc và quản lý hiện tại được lưu thành hai quan hệ riêng. Điều chuyển quản lý sau này không làm thay đổi người tuyển dụng.</div>
            </div>
        @else
            <div class="mt-8 space-y-5">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 p-4"><p class="text-xs text-slate-500">Nhân sự</p><p class="mt-1 font-semibold text-slate-800">{{ $name }}</p><p class="text-sm text-slate-500">{{ $phone }}</p></div>
                    <div class="rounded-xl border border-slate-200 p-4"><p class="text-xs text-slate-500">Chức danh</p><p class="mt-1 font-semibold text-[#0f3d2e]">{{ $roleLabels[$novaRole] ?? $novaRole }}</p></div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="staff-code" class="mb-1.5 block text-sm font-medium text-slate-700">Mã nhân viên</label><input id="staff-code" type="text" wire:model="staffCode" autocapitalize="characters" class="w-full rounded-xl border border-slate-300 px-4 py-3 uppercase outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10" placeholder="Nhập mã theo quy ước hiện hành">@error('staffCode')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror<p class="mt-1 text-xs text-slate-500">Tiền tố NS/NV chưa được chốt; Admin nhập mã theo quy ước đang áp dụng.</p></div>
                    <div><label for="staff-status" class="mb-1.5 block text-sm font-medium text-slate-700">Trạng thái sau khi tạo</label><select id="staff-status" wire:model="status" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 outline-none focus:border-[#276c4b]"><option value="training">Đào tạo — chưa đăng nhập NOVA</option><option value="active">Đang hoạt động — cấp quyền đăng nhập</option></select>@error('status')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                </div>

                @if(in_array($novaRole, ['ctv', 'expert'], true) && ! $managerUserId)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">Chưa có trưởng nhóm. Hồ sơ chỉ có thể được tạo ở trạng thái đào tạo.</div>
                @endif

                <label class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 text-sm leading-6 text-emerald-950"><input type="checkbox" wire:model="confirmed" class="mt-1 h-4 w-4 rounded border-emerald-400 text-[#0f3d2e] focus:ring-emerald-700"><span>Tôi đã kiểm tra thông tin, chức danh, mã nhân viên và quan hệ tổ chức. Mọi thay đổi sau khi tạo sẽ được lưu lịch sử.</span></label>
                @error('confirmed')<p class="-mt-3 text-sm text-red-700">{{ $message }}</p>@enderror
                @if($formError)<p role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $formError }}</p>@endif
            </div>
        @endif

        <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between">
            <div>@if($step > 1)<button type="button" wire:click="back" class="w-full rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto">Quay lại</button>@else<a href="{{ route('nova.staff') }}" class="block w-full rounded-xl px-5 py-3 text-center text-sm font-semibold text-slate-500 hover:bg-slate-50 sm:w-auto">Hủy</a>@endif</div>
            @if($step < 4)<button type="button" wire:click="next" wire:loading.attr="disabled" class="w-full rounded-xl bg-[#0f3d2e] px-6 py-3 text-sm font-semibold text-white disabled:opacity-60 sm:w-auto">Tiếp tục <span aria-hidden="true">→</span></button>@else<button type="button" wire:click="create" wire:loading.attr="disabled" class="w-full rounded-xl bg-[#0f3d2e] px-6 py-3 text-sm font-semibold text-white shadow-sm disabled:opacity-60 sm:w-auto"><span wire:loading.remove wire:target="create">Tạo hồ sơ nhân sự</span><span wire:loading wire:target="create">Đang lưu…</span></button>@endif
        </div>
    </div>
</section>
