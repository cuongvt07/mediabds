<section class="mx-auto max-w-5xl">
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
