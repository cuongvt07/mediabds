@php($initial = mb_strtoupper(mb_substr((string) collect(preg_split('/\s+/u', trim($user->name)))->last(), 0, 1)) ?: 'N')
<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="grid gap-4 p-4 sm:p-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1.4fr)] lg:items-center">
            <div class="flex items-center gap-4">
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#0f3d2e] to-[#1f7a56] text-2xl font-bold text-[#E3C565] ring-4 ring-emerald-100" aria-hidden="true">{{ $initial }}</span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2"><h2 class="truncate text-xl font-bold text-[#0f3d2e]">{{ $user->name }}</h2><span class="rounded-full bg-[#0f3d2e] px-2.5 py-0.5 text-xs font-semibold text-white">{{ $roleLabel }}</span></div>
                    <p class="mt-1 text-sm text-slate-600">Mã nhân sự <span class="font-semibold text-slate-800">{{ $profile->staff_code }}</span></p>
                    @if($relationship?->manager)<p class="mt-0.5 text-sm text-slate-600">Quản lý trực tiếp: <span class="font-medium text-slate-800">{{ $relationship->manager->name }}</span></p>@endif
                    <p class="mt-0.5 text-xs text-slate-500">Tham gia từ {{ ($profile->activated_at ?? $profile->created_at)?->format('d/m/Y') }}</p>
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach([['Nguồn đã nộp', $stats['submitted'], 'bg-emerald-50 text-emerald-900'], ['Đã duyệt vào kho', $stats['admitted'], 'bg-amber-50 text-amber-900'], ['Khách phụ trách', $stats['customers'], 'bg-sky-50 text-sky-900'], ['Việc đang mở', $stats['openTasks'], 'bg-violet-50 text-violet-900']] as [$label, $value, $tone])
                    <div class="rounded-xl p-3 {{ $tone }}"><dt class="text-xs">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold">{{ number_format($value) }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    @if(auth()->user()->mustChangeNovaPassword())
        <div role="alert" class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm leading-6 text-amber-950"><p class="font-semibold">Bạn cần đổi mật khẩu trước khi dùng NOVA</p><p>Mật khẩu hiện tại do quản trị viên đặt cho bạn. Hãy chọn mật khẩu riêng ở tab "Đổi mật khẩu" bên dưới; các chức năng khác sẽ mở lại ngay sau khi đổi xong.</p></div>
    @endif

    <section class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex gap-1 overflow-x-auto border-b border-slate-100 p-2" role="tablist" aria-label="Hồ sơ cá nhân">
                @foreach(['info' => 'Thông tin cá nhân', 'activity' => 'Lịch sử hoạt động', 'access' => 'Quyền truy cập', 'sessions' => 'Phiên đăng nhập', 'password' => 'Đổi mật khẩu'] + ($demoEnabled ? ['kpi' => 'KPI & hoa hồng (Demo)'] : []) as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" class="min-h-11 shrink-0 rounded-xl px-4 text-sm font-semibold {{ $tab === $key ? 'bg-[#0f3d2e] text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="p-4 sm:p-5">
                @if($tab === 'info')
                    <dl class="divide-y divide-slate-100 text-sm">
                        @foreach([['Họ và tên', $user->name], ['Số điện thoại', $user->phone ?: 'Chưa cập nhật'], ['Email', $user->email ?: 'Chưa cập nhật'], ['Vai trò', $roleLabel], ['Mã nhân sự', $profile->staff_code], ['Trạng thái', $profile->status === 'active' ? 'Đang hoạt động' : $profile->status]] as [$label, $value])
                            <div class="flex items-center justify-between gap-4 py-3"><dt class="text-slate-500">{{ $label }}</dt><dd class="text-right font-medium text-slate-900">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    <p class="mt-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-600">Thay đổi họ tên, vai trò hoặc quản lý do Admin thực hiện trong mục Nhân sự để giữ lịch sử tổ chức.</p>
                @elseif($tab === 'activity')
                    @if($activity->isEmpty())<p class="py-8 text-center text-sm text-slate-500">Chưa có hoạt động nào được ghi nhận.</p>
                    @else
                        <ol class="space-y-3">
                            @foreach($activity as $log)
                                <li class="flex items-start gap-3 rounded-xl bg-slate-50 p-3"><span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-600" aria-hidden="true"></span><div class="min-w-0"><p class="text-sm font-medium text-slate-900">{{ $eventLabels[$log->event] ?? 'Thao tác trong NOVA' }}</p><p class="text-xs text-slate-500">{{ $log->created_at->format('H:i d/m/Y') }}@if($log->reason) · {{ \Illuminate\Support\Str::limit($log->reason, 80) }}@endif</p></div></li>
                            @endforeach
                        </ol>
                        <p class="mt-3 text-xs text-slate-500">Hiển thị 25 thao tác gần nhất của riêng bạn.</p>
                    @endif
                @elseif($tab === 'kpi' && $kpi)
                    <div class="space-y-4">
                        <p class="rounded-xl border border-dashed border-amber-400 bg-amber-50/70 p-3 text-xs leading-5 text-amber-950"><span class="mr-1 rounded-full bg-amber-200 px-2 py-0.5 font-bold">DEMO</span>Chỉ tiêu và tỷ lệ chia dưới đây là số giả lập để xem trước giao diện, chưa phải quy tắc đã duyệt. Đây là ước tính chỉ để xem, không phải số tiền được chi trả.</p>
                        @if($kpi['target'] > 0)
                            @php($pct = min(100, (int) round($kpi['value'] / $kpi['target'] * 100)))
                            <div class="rounded-xl bg-slate-50 p-4"><div class="flex items-baseline justify-between"><p class="text-sm font-semibold text-slate-900">{{ $kpi['metric'] }}</p><p class="text-sm text-slate-600"><b class="text-lg text-[#0f3d2e]">{{ $kpi['value'] }}</b> / {{ $kpi['target'] }} ({{ $pct }}%)</p></div><div class="mt-2 h-3 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $kpi['metric'] }}"><div class="h-full rounded-full bg-gradient-to-r from-[#0f6b45] to-[#C9A227]" style="width: {{ $pct }}%"></div></div></div>
                        @else
                            <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Vai trò này chưa có chỉ tiêu KPI trong bộ số demo.</p>
                        @endif
                        <div class="grid grid-cols-2 gap-3"><div class="rounded-xl bg-emerald-50 p-4"><p class="text-xs text-emerald-900">Hoa hồng ước tính tháng này</p><p class="mt-1 text-xl font-bold text-emerald-900">{{ number_format($kpi['month_total'], 0, ',', '.') }} đ</p></div><div class="rounded-xl bg-sky-50 p-4"><p class="text-xs text-sky-900">Tổng ước tính (30 giao dịch gần nhất)</p><p class="mt-1 text-xl font-bold text-sky-900">{{ number_format($kpi['all_total'], 0, ',', '.') }} đ</p></div></div>
                        @if($kpi['rows']->isEmpty())
                            <p class="rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-500">Chưa có giao dịch nào gắn với bạn.</p>
                        @else
                            <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">@foreach($kpi['rows'] as $row)<li class="flex flex-col gap-1 p-3 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><p class="text-sm font-semibold text-slate-900">{{ $row['code'] }} · {{ $row['title'] }}</p><p class="text-xs text-slate-500">{{ $row['roles'] ?: 'Không có vai trò hưởng trong bộ số demo' }} · giá bán {{ number_format($row['price'], 0, ',', '.') }} đ @if($row['sold_at']) · {{ $row['sold_at']->format('d/m/Y') }}@endif</p></div><p class="shrink-0 text-sm font-bold text-[#0f3d2e]">{{ number_format($row['amount'], 0, ',', '.') }} đ</p></li>@endforeach</ul>
                        @endif
                    </div>
                @elseif($tab === 'password')
                    <form wire:submit="changePassword" class="max-w-md space-y-4">
                        <div><h3 class="text-sm font-semibold text-slate-800">Đổi mật khẩu</h3><p class="mt-1 text-xs text-slate-500">Sau khi đổi, các thiết bị khác sẽ bị đăng xuất; thiết bị này vẫn giữ đăng nhập.</p></div>
                        @if($passwordMessage)<p role="status" class="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ $passwordMessage }}</p>@endif
                        <label class="block text-sm font-medium text-slate-800">Mật khẩu hiện tại<input type="password" wire:model="currentPassword" autocomplete="current-password" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">@error('currentPassword')<small class="mt-1 block text-xs text-red-700">{{ $message }}</small>@enderror</label>
                        <label class="block text-sm font-medium text-slate-800">Mật khẩu mới <span class="font-normal text-slate-500">(ít nhất 12 ký tự)</span><input type="password" wire:model="newPassword" autocomplete="new-password" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">@error('newPassword')<small class="mt-1 block text-xs text-red-700">{{ $message }}</small>@enderror</label>
                        <label class="block text-sm font-medium text-slate-800">Nhập lại mật khẩu mới<input type="password" wire:model="newPassword_confirmation" autocomplete="new-password" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
                        <button type="submit" wire:loading.attr="disabled" class="min-h-11 rounded-xl bg-[#0f3d2e] px-5 py-2 text-sm font-semibold text-white disabled:opacity-60">Đổi mật khẩu</button>
                    </form>
                @elseif($tab === 'sessions')
                    <div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="text-sm font-semibold text-slate-800">Thiết bị đang đăng nhập</h3><p class="mt-1 text-xs text-slate-500">Nếu thấy thiết bị lạ, hãy đăng xuất ngay và báo Admin đổi mật khẩu.</p></div>@if($sessions->where('current', false)->count() > 0)<button type="button" wire:click="revokeOtherSessions" wire:confirm="Đăng xuất tất cả thiết bị khác, chỉ giữ thiết bị này?" class="min-h-11 rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Đăng xuất thiết bị khác</button>@endif</div>
                    @if($sessionMessage)<p role="status" class="mt-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800">{{ $sessionMessage }}</p>@endif
                    @if($sessionError)<p role="alert" class="mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $sessionError }}</p>@endif
                    <ul class="mt-3 divide-y divide-slate-100">
                        @forelse($sessions as $session)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-900">{{ $session['device'] }}@if($session['current'])<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">Thiết bị này</span>@endif</p><p class="text-xs text-slate-500">IP {{ $session['ip'] ?: '—' }} · hoạt động {{ $session['last_active']->diffForHumans() }}</p></div>@unless($session['current'])<button type="button" wire:click="revokeSession('{{ $session['handle'] }}')" wire:confirm="Đăng xuất thiết bị này?" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Đăng xuất</button>@endunless</li>
                        @empty<li class="py-6 text-center text-sm text-slate-500">Không có phiên nào đang hoạt động.</li>
                        @endforelse
                    </ul>
                @else
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4"><p class="text-sm font-semibold text-[#0f3d2e]">Phạm vi dữ liệu của vai trò {{ $roleLabel }}</p><p class="mt-1 text-sm text-slate-700">{{ $roleScope }}</p></div>
                    <h3 class="mt-4 text-sm font-semibold text-slate-800">Yêu cầu xem thông tin chủ nhà của bạn</h3>
                    @if($grants->isEmpty())<p class="mt-2 text-sm text-slate-500">Bạn chưa gửi yêu cầu nào. Xin quyền tại chi tiết sản phẩm trong Kho bất động sản.</p>
                    @else
                        <ul class="mt-2 divide-y divide-slate-100">
                            @foreach($grants as $grant)
                                @php($state = $grant->displayState())
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm"><div><p class="font-medium text-slate-900">{{ $grant->listing?->code ?: 'SP-'.$grant->listing_id }}</p><p class="text-xs text-slate-500">{{ $grant->created_at->format('H:i d/m/Y') }}{{ $grant->expires_at && $state === 'active' ? ' · hết hạn '.$grant->expires_at->format('H:i d/m') : '' }}</p></div><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ ['pending' => 'bg-amber-100 text-amber-900', 'active' => 'bg-emerald-100 text-emerald-800', 'expired' => 'bg-slate-100 text-slate-600', 'revoked' => 'bg-red-100 text-red-800', 'rejected' => 'bg-red-100 text-red-800', 'cancelled' => 'bg-slate-100 text-slate-600'][$state] ?? 'bg-slate-100 text-slate-600' }}">{{ ['pending' => 'Chờ duyệt', 'active' => 'Đang hiệu lực', 'expired' => 'Đã hết hạn', 'revoked' => 'Đã thu hồi', 'rejected' => 'Đã từ chối', 'cancelled' => 'Đã hủy'][$state] ?? $state }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>
        </div>

        <aside class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Thao tác nhanh">
            <h3 class="font-semibold text-[#0f3d2e]">Thao tác nhanh</h3>
            <div class="mt-3 grid gap-2">
                @if(auth()->user()->hasNovaRole(['admin', 'team_lead_ctv', 'ctv', 'team_lead_expert', 'expert']))<a href="{{ route('nova.listings') }}" class="flex min-h-11 items-center justify-center rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Nộp nguồn hàng</a>@endif
                <a href="{{ route('nova.customers') }}" class="flex min-h-11 items-center justify-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white">Khách hàng của tôi</a>
                <a href="{{ route('nova.tasks') }}" class="flex min-h-11 items-center justify-center rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white">Công việc & lịch hẹn</a>
                <a href="{{ route('nova.reports') }}" class="flex min-h-11 items-center justify-center rounded-xl border border-[#0f3d2e] px-4 py-2 text-sm font-semibold text-[#0f3d2e]">Báo cáo điều hành</a>
            </div>
        </aside>
    </section>
</div>
