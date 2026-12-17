@php($novaRoles = ['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant'])
@php($novaUnread = auth()->user()->novaNotifications()->whereNull('read_at')->count())
<div class="-m-3 lg:hidden">
    <div class="relative overflow-hidden bg-gradient-to-b from-[#e3f5ec] to-[#d4eee2]">
                <div class="relative flex items-center gap-3 px-4 pb-1 pt-4">
            <x-nova-logo :size="60" />
            <div class="min-w-0 flex-1"><p class="text-2xl font-bold leading-tight text-[#0f3d2e]">NOVA Living</p><p class="text-[10px] font-semibold uppercase tracking-wide text-slate-600">Kiến tạo cuộc sống thịnh vượng</p></div>
            <a href="{{ route('nova.notifications') }}" aria-label="Thông báo, {{ $novaUnread }} chưa đọc" class="relative grid h-11 w-11 place-items-center rounded-full text-[#0f3d2e]"><x-nova-icon name="icon-thong-bao" class="h-6 w-6"/>@if($novaUnread > 0)<span class="absolute right-0.5 top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $novaUnread > 99 ? '99+' : $novaUnread }}</span>@endif</a>
        </div>
        <img src="{{ asset('nova/art/header-banner.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none relative mt-1 block h-auto w-full scale-[1.0]">
    </div>
    <div class="relative -mt-8 space-y-5 px-4 pb-6">
        <section class="relative overflow-hidden rounded-3xl border border-emerald-900/10 bg-white p-5 shadow-lg shadow-emerald-950/5">
            <img src="{{ asset('nova/art/house-wide.jpg') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-2 -right-6 h-24 w-auto mix-blend-multiply">
            <div class="flex items-center gap-2 text-sm text-slate-700"><span class="text-2xl" aria-hidden="true">👋</span><span>Xin chào,<br><strong class="text-base text-[#0f3d2e]">{{ auth()->user()->name }}</strong></span></div>
            <h2 class="mt-3 text-2xl font-bold leading-tight text-[#0f3d2e]">Không gian vận hành <span class="text-3xl">NOVA Living</span></h2>
            <p class="mt-2 max-w-[58%] text-sm leading-6 text-slate-600">Các phân hệ sẽ được mở lần lượt theo roadmap, sau khi hoàn tất quyền truy cập và quy trình nghiệp vụ tương ứng.</p>
        </section>
        <section aria-label="Truy cập nhanh">
            <h3 class="mb-3 flex items-center gap-2 text-lg font-bold text-[#0f3d2e]"><span class="h-5 w-1 rounded-full bg-[#1f7a4f]"></span>Truy cập nhanh</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><x-nova-icon name="icon-nhan-su" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Tài khoản</p><p class="mt-1 break-all text-xs text-slate-600">{{ auth()->user()->novaStaffProfile->staff_code }}</p></div>
                @if(auth()->user()->hasNovaRole($novaRoles))
                    <a href="{{ route('nova.inventory') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-kho-bds" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Kho bất động sản</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Tra cứu sản phẩm đã xác minh, duyệt vào kho và có giá cuối được phê duyệt.</p></a>
                @endif
                @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']))
                    <a href="{{ route('nova.listings') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-nguon-hang" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Nguồn hàng</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Đăng ký, quản lý kho bất động sản.</p></a>
                @else
                    <a href="{{ route('nova.reports') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-bao-cao" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Báo cáo</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Theo dõi hoạt động trong phạm vi được giao.</p></a>
                @endif
                @if(auth()->user()->hasNovaRole($novaRoles))
                    <a href="{{ route('nova.customers') }}" class="relative rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><span class="absolute right-3 top-3 text-slate-400" aria-hidden="true">›</span><x-nova-icon name="icon-crm-khach-hang" class="h-8 w-8 text-[#1f7a4f]"/><p class="mt-3 text-sm font-bold text-[#0f3d2e]">Hỗ trợ &amp; CSKH</p><p class="mt-1 text-[11px] leading-4 text-slate-600">Đồng hành cùng bạn.</p></a>
                @endif
            </div>
        </section>
    </div>
</div>
<section class="mx-auto hidden max-w-5xl lg:block">
    <div class="rounded-3xl border border-emerald-900/10 bg-white p-7 shadow-sm sm:p-10">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#C9A227]">Xin chào, {{ auth()->user()->name }}</p>
        <h2 class="mt-3 text-2xl font-semibold text-[#0f3d2e]">Không gian vận hành NOVA Living</h2>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">Các phân hệ sẽ được mở lần lượt theo roadmap, sau khi hoàn tất quyền truy cập và quy trình nghiệp vụ tương ứng.</p>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                <p class="text-sm font-semibold text-[#0f3d2e]">Tài khoản</p>
                <p class="mt-2 text-sm text-slate-600">{{ auth()->user()->novaStaffProfile->staff_code }}</p>
            </div>
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']))
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Kho bất động sản</p>
                    <p class="mt-2 text-sm text-slate-600">Tra cứu sản phẩm đã xác minh, duyệt vào kho và có giá cuối được phê duyệt.</p>
                    <a href="{{ route('nova.inventory') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở kho BĐS <span aria-hidden="true">→</span></a>
                </div>
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Ghép khách với kho hàng</p>
                    <p class="mt-2 text-sm text-slate-600">Xem các gợi ý theo nhu cầu khách, kiểm tra từng tiêu chí và xác nhận thủ công.</p>
                    <a href="{{ route('nova.matches') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở danh sách ghép khách <span aria-hidden="true">→</span></a>
                </div>
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Marketing thủ công</p>
                    <p class="mt-2 text-sm text-slate-600">Chọn sản phẩm đã duyệt, tự soạn bài nháp và lưu liên kết sau khi tự đăng.</p>
                    <a href="{{ route('nova.marketing') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở giỏ marketing <span aria-hidden="true">→</span></a>
                </div>
            @endif
            <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                <p class="text-sm font-semibold text-[#0f3d2e]">Báo cáo điều hành</p>
                <p class="mt-2 text-sm text-slate-600">Theo dõi nguồn hàng, kho, khách, công việc và nội dung trong phạm vi được giao.</p>
                <a href="{{ route('nova.reports') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở báo cáo <span aria-hidden="true">→</span></a>
            </div>
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert', 'consultant']))
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Nhắc việc & lịch hẹn</p>
                    <p class="mt-2 text-sm text-slate-600">Xem việc đến giờ nhắc, việc quá hạn và lịch hẹn sắp tới trong phạm vi của bạn.</p>
                    <a href="{{ route('nova.reminders') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở nhắc việc <span aria-hidden="true">→</span></a>
                </div>
            @endif
            <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                <p class="text-sm font-semibold text-[#0f3d2e]">Nhân sự & tổ chức</p>
                <p class="mt-2 text-sm text-slate-600">Tạo hồ sơ, theo dõi cây quản lý và cây tuyển dụng, quản lý trạng thái tài khoản.</p>
                @if(auth()->user()->hasNovaRole(['admin']))
                    <a href="{{ route('nova.staff') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở quản trị nhân sự <span aria-hidden="true">→</span></a>
                @else
                    <p class="mt-4 text-xs text-slate-500">Quyền truy cập hiển thị theo vai trò NOVA của bạn.</p>
                @endif
            </div>
            @if(auth()->user()->hasNovaRole(['admin']))
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Sổ giao dịch</p>
                    <p class="mt-2 text-sm text-slate-600">Tra cứu khoản giao dịch legacy đã ghi trên sản phẩm NOVA; màn chỉ đọc và không tính hoa hồng.</p>
                    <a href="{{ route('nova.transactions') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở sổ giao dịch <span aria-hidden="true">→</span></a>
                </div>
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Nhật ký kiểm toán</p>
                    <p class="mt-2 text-sm text-slate-600">Tra cứu sự kiện, người thao tác, lý do và dữ liệu trước/sau trong hệ thống.</p>
                    <a href="{{ route('nova.audit') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở nhật ký <span aria-hidden="true">→</span></a>
                </div>
            @endif
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']))
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Nguồn hàng</p>
                    <p class="mt-2 text-sm text-slate-600">Nhập một lần, rà trùng và theo dõi hồ sơ xác minh theo phạm vi được giao.</p>
                    <a href="{{ route('nova.listings') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở nguồn hàng <span aria-hidden="true">→</span></a>
                </div>
            @endif
            @if(auth()->user()->hasNovaRole(['admin', 'team_lead_expert', 'expert']))
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5">
                    <p class="text-sm font-semibold text-[#0f3d2e]">Định giá</p>
                    <p class="mt-2 text-sm text-slate-600">Rà hồ sơ đã xác minh, gửi đề xuất có căn cứ hoặc duyệt độc lập theo quyền.</p>
                    <a href="{{ route('nova.valuations') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f3d2e] hover:underline">Mở hàng đợi định giá <span aria-hidden="true">→</span></a>
                </div>
            @endif
        </div>
    </div>
</section>
