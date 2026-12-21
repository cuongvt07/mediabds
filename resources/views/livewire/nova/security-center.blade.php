<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8">
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <p class="text-xs font-medium text-[#C9A227]">Bảo mật · Quyền truy cập dữ liệu nhạy cảm</p>
        <h2 class="mt-1 text-lg font-semibold text-[#0f3d2e]">Trung tâm bảo mật</h2>
        <p class="mt-1 text-xs text-slate-500">Duyệt yêu cầu xem thông tin chủ nhà, theo dõi quyền đang hiệu lực và thu hồi khi cần. Người gửi không thể tự duyệt yêu cầu của mình.</p>
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-6" aria-label="Tổng quan bảo mật">
        @foreach([
            ['Chờ duyệt', $stats['pending'], $stats['pending'] > 0 ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-slate-200 bg-white text-slate-700'],
            ['Quyền đang hiệu lực', $stats['active'], 'border-emerald-200 bg-emerald-50 text-emerald-900'],
            ['Sắp hết hạn (≤ 1 giờ)', $stats['expiring'], 'border-slate-200 bg-white text-slate-700'],
            ['Lượt xem liên hệ 24 giờ', $stats['views24h'], 'border-slate-200 bg-white text-slate-700'],
            ['Truy cập bị chặn 24 giờ', $stats['denied24h'], $stats['denied24h'] > 0 ? 'border-red-200 bg-red-50 text-red-800' : 'border-slate-200 bg-white text-slate-700'],
            ['Cảnh báo bảo mật', $stats['alerts'], $stats['alerts'] > 0 ? 'border-red-200 bg-red-50 text-red-800' : 'border-slate-200 bg-white text-slate-700'],
        ] as [$label, $value, $tone])
            <article class="rounded-2xl border p-4 {{ $tone }}"><p class="text-xs">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ number_format($value) }}</p></article>
        @endforeach
    </section>

    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Tình trạng hệ thống">
        @foreach([
            ['Nhân sự đang hoạt động', $stats['staff_active'], 'border-slate-200 bg-white text-slate-700'],
            ['Phiên đăng nhập đang mở', $stats['sessions_live'], 'border-slate-200 bg-white text-slate-700'],
            ['Cảnh báo mức cao chưa xử lý', $stats['alerts_high'], $stats['alerts_high'] > 0 ? 'border-red-200 bg-red-50 text-red-800' : 'border-slate-200 bg-white text-slate-700'],
            ['Tài khoản đang bị tạm khóa', $stats['locked'], $stats['locked'] > 0 ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-slate-200 bg-white text-slate-700'],
        ] as [$label, $value, $tone])
            <article class="rounded-2xl border p-4 {{ $tone }}"><p class="text-xs">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ number_format($value) }}</p></article>
        @endforeach
    </section>

    @if($message)<p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ $message }}</p>@endif
    @if($error)<p role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $error }}</p>@endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 p-2" role="tablist" aria-label="Nhóm yêu cầu truy cập">
            @foreach(['pending' => 'Chờ duyệt', 'active' => 'Đang hiệu lực', 'history' => 'Lịch sử', 'alerts' => 'Cảnh báo'.($stats['alerts'] ? ' ('.$stats['alerts'].')' : ''), 'sessions' => 'Phiên đăng nhập', 'resets' => 'Yêu cầu mật khẩu'.($stats['resets'] ? ' ('.$stats['resets'].')' : ''), 'deny' => 'Quy tắc chặn'] + ($demo->enabled() ? ['policy' => 'Chính sách (Demo)'] : []) as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" class="min-h-11 shrink-0 rounded-xl px-4 text-sm font-semibold {{ $tab === $key ? 'bg-[#0f3d2e] text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}@if($key === 'pending' && $stats['pending'] > 0) <span class="ml-1 rounded-full bg-amber-400 px-2 py-0.5 text-xs text-slate-900">{{ $stats['pending'] }}</span>@endif</button>
            @endforeach
        </div>

        @if($tempPassword)
            <div role="alert" class="m-4 rounded-2xl border-2 border-amber-400 bg-amber-50 p-4 sm:m-5">
                <p class="font-semibold text-amber-950">Mật khẩu tạm cho {{ $tempPasswordFor }}</p>
                <p class="mt-2 select-all rounded-xl bg-white px-4 py-3 text-center font-mono text-2xl font-bold tracking-wider text-slate-900" data-temp-password>{{ $tempPassword }}</p>
                <p class="mt-2 text-sm leading-6 text-amber-950">Chỉ hiện một lần và không được lưu ở đâu. Hãy đọc qua điện thoại hoặc đưa trực tiếp cho đúng người, không gửi qua nhóm chat. Họ đã bị đăng xuất khỏi mọi thiết bị và phải đặt mật khẩu mới ngay khi đăng nhập.</p>
                <button type="button" wire:click="clearTempPassword" class="mt-3 min-h-11 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Đã chuyển cho người đó, ẩn mật khẩu</button>
            </div>
        @endif

        @if($tab === 'deny')
            <div class="space-y-5 p-4 sm:p-5">
                <p class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm leading-6 text-slate-700">Quy tắc chặn luôn thắng quyền đã được duyệt. Mỗi quy tắc nhắm một người hoặc một vai trò, một loại dữ liệu, có thể giới hạn một sản phẩm và thời hạn. Không áp dụng được cho Admin. Gỡ quy tắc không xóa lịch sử.</p>
                <form wire:submit="createDenyRule" class="grid gap-3 rounded-2xl border border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="text-xs font-medium text-slate-600">Chặn theo
                        <select wire:model.live="denyType" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm"><option value="user">Một nhân sự</option><option value="role">Cả một vai trò</option></select></label>
                    @if($denyType === 'user')
                        <label class="text-xs font-medium text-slate-600">Nhân sự
                            <select wire:model="denyUserId" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm"><option value="">Chọn nhân sự…</option>@foreach($denyStaff as $s)<option value="{{ $s->user_id }}">{{ $s->staff_code }} · {{ $s->user?->name }}</option>@endforeach</select>@error('denyUser')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    @else
                        <label class="text-xs font-medium text-slate-600">Vai trò
                            <select wire:model="denyRole" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm"><option value="">Chọn vai trò…</option>@foreach(\App\Services\NovaDenyRuleService::ROLES as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select>@error('denyRole')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    @endif
                    <label class="text-xs font-medium text-slate-600">Dữ liệu bị chặn
                        <select wire:model="denyPermission" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@foreach(\App\Services\NovaDenyRuleService::PERMISSIONS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>@error('denyPermission')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="text-xs font-medium text-slate-600">Mã sản phẩm (để trống = mọi sản phẩm)
                        <input wire:model="denyListing" maxlength="40" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm" placeholder="VD: NOVA-261201-AB12C">@error('denyListing')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="text-xs font-medium text-slate-600">Thời hạn
                        <select wire:model="denyDays" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">@foreach(\App\Services\NovaDenyRuleService::DURATIONS as $d => $l)<option value="{{ $d }}">{{ $l }}</option>@endforeach</select>@error('denyDays')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="text-xs font-medium text-slate-600 sm:col-span-2 lg:col-span-3">Lý do (hiển thị cho người bị chặn)
                        <textarea wire:model="denyReason" rows="2" class="mt-1 w-full rounded-xl border-slate-300 text-sm" placeholder="Ví dụ: đang điều tra nghi lộ thông tin chủ nhà"></textarea>@error('denyReason')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <div class="sm:col-span-2 lg:col-span-3"><button class="min-h-11 rounded-xl bg-red-700 px-5 py-2 text-sm font-semibold text-white" wire:loading.attr="disabled" wire:target="createDenyRule">Đặt quy tắc chặn</button></div>
                </form>
                @if($denyRules->isEmpty())
                    <p class="py-6 text-center text-sm text-slate-500">Chưa có quy tắc chặn nào.</p>
                @else
                    <ul class="divide-y divide-slate-100 rounded-2xl border border-slate-200">
                        @foreach($denyRules as $rule)
                            @php($live = $rule->isInForce())
                            <li class="space-y-2 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="min-w-0"><p class="font-semibold text-slate-900">{{ $rule->subject_type === 'user' ? ($rule->subjectUser?->name ?? 'Nhân sự đã xóa') : 'Vai trò '.$rule->subject_role }} <span class="font-normal text-slate-600">· {{ \App\Services\NovaDenyRuleService::PERMISSIONS[$rule->permission] ?? $rule->permission }} · {{ $rule->listing?->code ?? 'mọi sản phẩm' }}</span></p>
                                        <p class="mt-1 text-sm text-slate-600">{{ $rule->reason }}</p>
                                        <p class="mt-1 text-xs text-slate-500">Tạo bởi {{ $rule->creator?->name ?? 'Admin đã xóa' }} lúc {{ $rule->created_at->format('d/m/Y H:i') }}{{ $rule->expires_at ? ' · hết hạn '.$rule->expires_at->format('d/m/Y H:i') : ' · không giới hạn' }}@if($rule->disabled_at) · đã gỡ bởi {{ $rule->disabler?->name ?? 'Admin đã xóa' }} lúc {{ $rule->disabled_at->format('d/m/Y H:i') }}: {{ $rule->disabled_reason }}@endif</p></div>
                                    <div class="flex items-center gap-2"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $live ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-600' }}">{{ $live ? 'Đang chặn' : ($rule->disabled_at ? 'Đã gỡ' : 'Hết hạn') }}</span>@if($live)<button type="button" wire:click="startDisableRule({{ $rule->id }})" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Gỡ quy tắc</button>@endif</div>
                                </div>
                                @if($disablingRuleId === $rule->id)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><label class="block text-sm font-medium text-slate-800">Lý do gỡ<textarea wire:model="note" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea></label>
                                    <div class="mt-2 flex gap-2"><button type="button" wire:click="confirmDisableRule" class="min-h-11 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Xác nhận gỡ</button><button type="button" wire:click="cancelDisableRule" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Hủy</button></div></div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @elseif($tab === 'policy')
            <div class="space-y-4 p-4 sm:p-5">
                <p class="rounded-xl border border-dashed border-amber-400 bg-amber-50/70 p-3 text-sm leading-6 text-amber-950"><span class="mr-1 rounded-full bg-amber-200 px-2 py-0.5 text-xs font-bold">DEMO</span>Bộ quy tắc giả lập phiên bản <b>{{ $demo->version() }}</b>. Mọi quyết định cho/chặn đều ghi phiên bản này vào nhật ký. Cần thay bằng quy tắc được duyệt trước khi chạy thật; cấu hình ở <code>config/nova_demo.php</code>.</p>
                <div><h3 class="font-semibold text-slate-900">Quy tắc CHẶN (ưu tiên hơn mọi quyền được duyệt, Admin được miễn)</h3>
                    <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm">
                        <li class="p-3"><b>D1 · Sản phẩm giá trị cao:</b> giá từ {{ number_format(config('nova_demo.deny.high_value_vnd') / 1000000000, 0) }} tỷ trở lên, chỉ Admin được xem thông tin chủ nhà và giấy tờ gốc; nhân sự khác không thể xin quyền.</li>
                        <li class="p-3"><b>D2 · Ngoài giờ làm việc:</b> từ {{ sprintf('%02d', config('nova_demo.deny.quiet_hours.start')) }}:00 đến {{ sprintf('%02d', config('nova_demo.deny.quiet_hours.end')) }}:00, nhân sự không được xem thông tin chủ nhà hay giấy tờ gốc dù đã được duyệt.</li>
                    </ul></div>
                <div><h3 class="font-semibold text-slate-900">Giấy tờ gốc</h3><p class="mt-1 text-sm text-slate-600">PDF đính kèm lúc nhập nguồn chỉ mở được khi bạn có quyền xem thông tin chủ nhà của sản phẩm đó (Admin, người lấy nguồn hoặc quyền đã được duyệt) và không vướng quy tắc chặn. Mỗi lần mở hoặc bị từ chối đều được ghi nhật ký.</p></div>
                <div><h3 class="font-semibold text-slate-900">Hoa hồng và KPI giả lập</h3><p class="mt-1 text-sm text-slate-600">Hoa hồng {{ rtrim(rtrim(number_format(config('nova_demo.commission.rate_of_price') * 100, 2), '0'), '.') }}% giá bán, chia: {{ collect(config('nova_demo.commission.split'))->map(fn ($p, $k) => \App\Services\NovaDemoRules::SPLIT_LABELS[$k].' '.$p.'%')->implode(' · ') }}. Chỉ ước tính để xem, không chi trả.</p></div>
            </div>
        @elseif($tab === 'resets')
            <div class="divide-y divide-slate-100">
                @forelse($resetRequests as $req)
                    <article wire:key="reset-{{ $req->id }}" class="space-y-3 p-4 sm:p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0"><h3 class="font-semibold text-slate-900">{{ $req->staff?->name ?: 'Nhân sự đã xóa' }} <span class="ml-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-normal text-slate-700">{{ $req->staffProfile?->staff_code }}</span></h3>
                            <p class="mt-1 text-sm text-slate-600">Gửi {{ $req->created_at->diffForHumans() }} · {{ $req->created_at->format('H:i d/m/Y') }}@if($req->staff?->phone) · điện thoại {{ $req->staff->phone }}@endif · IP {{ $req->requested_ip ?: '—' }}</p></div>
                            <div class="flex shrink-0 flex-wrap gap-2"><button type="button" wire:click="startReset({{ $req->staff_user_id }})" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Đặt lại mật khẩu</button><button type="button" wire:click="startDismiss({{ $req->id }})" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Bỏ qua</button></div>
                        </div>
                        @if($dismissRequestId === $req->id)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><label class="block text-sm font-medium text-slate-800">Lý do bỏ qua (bắt buộc)<textarea wire:model="note" rows="2" maxlength="1000" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" placeholder="Ví dụ: không xác minh được người gọi"></textarea></label>
                            <div class="mt-2 flex gap-2"><button type="button" wire:click="confirmDismiss" class="min-h-11 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Xác nhận bỏ qua</button><button type="button" wire:click="cancelDismiss" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Hủy</button></div></div>
                        @endif
                    </article>
                @empty
                    <div class="px-5 py-10 text-center"><p class="font-medium text-slate-700">Không có yêu cầu đặt lại mật khẩu nào đang chờ</p><p class="mt-1 text-sm text-slate-500">Nhân sự quên mật khẩu có thể gửi yêu cầu từ trang đăng nhập.</p></div>
                @endforelse
            </div>
            <div class="border-t border-slate-100 bg-slate-50 p-4 sm:p-5">
                <label for="nova-reset-pick" class="block text-sm font-medium text-slate-800">Chủ động đặt lại cho một nhân sự (không cần yêu cầu)</label>
                <select id="nova-reset-pick" wire:change="startReset($event.target.value)" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm sm:max-w-md"><option value="">Chọn nhân sự…</option>@foreach($resettable as $p)<option value="{{ $p->user_id }}">{{ $p->staff_code }} · {{ $p->user?->name }}</option>@endforeach</select>
            </div>
            @if($resetTarget)
                <div class="border-t border-slate-200 p-4 sm:p-5"><div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                    <p class="font-semibold text-slate-900">Đặt lại mật khẩu cho {{ $resetTarget->user?->name }} · {{ $resetTarget->staff_code }}</p>
                    <p class="mt-1 text-sm leading-6 text-slate-700">Hệ thống tạo một mật khẩu tạm, đăng xuất người này khỏi mọi thiết bị và buộc họ đổi mật khẩu ngay khi đăng nhập. Mật khẩu tạm chỉ hiện cho bạn một lần.</p>
                    <label class="mt-3 flex items-start gap-2 text-sm text-slate-800"><input type="checkbox" wire:model="identityChecked" class="mt-1 h-4 w-4 rounded border-slate-300"> <span>Tôi đã xác minh danh tính người này bằng kênh khác (gọi điện vào số đã lưu, gặp trực tiếp).</span></label>
                    <label class="mt-3 block text-sm font-medium text-slate-800">Ghi chú xác minh (bắt buộc)<textarea wire:model="note" rows="2" maxlength="1000" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" placeholder="Ví dụ: gọi số 09xx đã lưu, đúng giọng và hỏi đúng thông tin"></textarea></label>
                    <div class="mt-3 flex gap-2"><button type="button" wire:click="confirmReset" wire:loading.attr="disabled" wire:target="confirmReset" class="min-h-11 rounded-xl bg-red-700 px-4 py-2 text-sm font-semibold text-white">Tạo mật khẩu tạm</button><button type="button" wire:click="cancelReset" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Hủy</button></div>
                </div></div>
            @endif
        @elseif($tab === 'sessions')
            @if($sessions->isEmpty())
                <div class="px-5 py-12 text-center"><p class="font-medium text-slate-700">Không có phiên nào đang hoạt động</p></div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($sessions as $session)
                        <article class="space-y-3 p-4 sm:p-5">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold text-slate-900">{{ $session['user_name'] }}</h3><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700">{{ $session['staff_code'] }}</span>@if($session['current'])<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Phiên của bạn</span>@endif</div>
                                <p class="mt-1 text-sm text-slate-600">{{ $session['device'] }} · IP {{ $session['ip'] ?: '—' }} · hoạt động {{ $session['last_active']->diffForHumans() }}</p></div>
                                @unless($session['current'])<div class="flex shrink-0 flex-wrap gap-2"><button type="button" wire:click="startSessionRevoke({{ $session['user_id'] }}, '{{ $session['handle'] }}')" class="min-h-11 rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Thu hồi phiên</button><button type="button" wire:click="startSessionRevokeAll({{ $session['user_id'] }})" class="min-h-11 rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Thu hồi mọi phiên của người này</button></div>@endunless
                            </div>
                            @if($actingSession === $session['handle'] || ($actingSession === 'all' && $actingSessionUser === $session['user_id'] && $sessions->firstWhere('user_id', $session['user_id'])['handle'] === $session['handle']))
                                <div class="rounded-xl border border-red-100 bg-red-50/60 p-3"><label class="block text-sm font-medium text-slate-800">Lý do thu hồi<textarea wire:model="note" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" placeholder="Ví dụ: thiết bị lạ, nghi lộ mật khẩu"></textarea></label>
                                <div class="mt-2 flex gap-2"><button type="button" wire:click="confirmSessionRevoke" class="min-h-11 rounded-xl bg-red-700 px-4 py-2 text-sm font-semibold text-white">{{ $actingSession === 'all' ? 'Xác nhận thu hồi mọi phiên' : 'Xác nhận thu hồi' }}</button><button type="button" wire:click="cancelSessionRevoke" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Hủy</button></div></div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
            <p class="border-t border-slate-100 bg-slate-50 px-4 py-3 text-xs leading-5 text-slate-500">Danh sách gồm các phiên còn hiệu lực của nhân sự NOVA (tối đa 60 phiên gần nhất). Thu hồi sẽ đăng xuất thiết bị đó, ghi nhật ký kiểm toán và gửi thông báo cho người bị thu hồi. Mã phiên không bao giờ hiển thị.</p>
        @elseif($tab === 'alerts')
            @php($visibleAlerts = $showAcked ? $alerts : $alerts->where('acked', false))
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
                <p class="text-sm text-slate-600">{{ $stats['alerts'] }} cảnh báo cần xử lý@if($stats['alerts_acked']) · {{ $stats['alerts_acked'] }} đã xử lý@endif</p>
                @if($stats['alerts_acked'])<label class="flex min-h-11 items-center gap-2 text-sm text-slate-700"><input type="checkbox" wire:model.live="showAcked" class="h-4 w-4 rounded border-slate-300"> Hiện cả cảnh báo đã xử lý</label>@endif
            </div>
            @if($visibleAlerts->isEmpty())
                <div class="px-5 py-12 text-center"><p class="font-medium text-slate-700">{{ $alerts->isEmpty() ? 'Chưa có cảnh báo nào' : 'Không còn cảnh báo nào cần xử lý' }}</p><p class="mt-1 text-sm text-slate-500">Hệ thống kiểm tra nhật ký theo các ngưỡng bên dưới và sẽ hiện cảnh báo tại đây.</p></div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($visibleAlerts as $alert)
                        <article wire:key="alert-{{ $alert['key'] }}" class="space-y-3 p-4 sm:p-5 {{ $alert['acked'] ? 'bg-slate-50/70' : '' }}">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $alert['severity'] === 'high' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900' }}">{{ $alert['severity'] === 'high' ? 'Cao' : 'Trung bình' }}</span>@if($alert['acked'])<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Đã xử lý</span>@endif<h3 class="font-semibold text-slate-900">{{ $alert['title'] }}</h3></div>
                                    <p class="mt-1 text-sm text-slate-700">{{ $alert['actor_name'] ?? ('Mã nhân viên: '.($alert['code'] ?: '—')) }} · {{ $alert['detail'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Lần gần nhất: {{ \Illuminate\Support\Carbon::parse($alert['last_at'])->format('H:i d/m/Y') }}</p>
                                    @if($alert['acked'])<p class="mt-1 text-xs text-emerald-800">{{ $alert['acked_by'] }} đánh dấu đã xử lý lúc {{ $alert['acked_at']->format('H:i d/m/Y') }}: {{ $alert['acked_reason'] }}</p>@endif
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-2">
                                    @unless($alert['acked'])<button type="button" wire:click="startAlertAck('{{ $alert['key'] }}')" class="min-h-11 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Đánh dấu đã xử lý</button>@endunless
                                    <a href="{{ route('nova.audit') }}" class="flex min-h-11 items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Xem nhật ký</a>
                                </div>
                            </div>
                            @if($actingAlert === $alert['key'])
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><label class="block text-sm font-medium text-slate-800">Ghi chú xử lý (bắt buộc)<textarea wire:model="note" rows="2" maxlength="500" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" placeholder="Ví dụ: đã liên hệ nhân sự, đúng thao tác công việc"></textarea></label>
                                @error('note')<p role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                                <p class="mt-1 text-xs text-slate-500">Cảnh báo sẽ hiện lại nếu có thêm hoạt động đáng ngờ mới sau thời điểm này.</p>
                                <div class="mt-2 flex gap-2"><button type="button" wire:click="confirmAlertAck" class="min-h-11 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Xác nhận</button><button type="button" wire:click="cancelAlertAck" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Hủy</button></div></div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
            <p class="border-t border-slate-100 bg-slate-50 px-4 py-3 text-xs leading-5 text-slate-500">Ngưỡng hiện tại: ≥ 5 lần đăng nhập sai/bị khóa với một mã nhân viên, hoặc ≥ 10 lần từ một địa chỉ IP, trong 1 giờ · ≥ 3 lần bị chặn xem thông tin chủ nhà trong 24 giờ · ≥ 8 lượt xem thông tin chủ nhà trong 24 giờ · ≥ 40 lượt xem chi tiết sản phẩm trong 1 giờ · ≥ 5 địa chỉ IP đăng nhập trong 24 giờ. Cảnh báo chỉ để theo dõi, không tự khóa tài khoản.</p>
        @elseif($rows->isEmpty())
            <div class="px-5 py-12 text-center"><p class="font-medium text-slate-700">{{ ['pending' => 'Không có yêu cầu nào đang chờ duyệt', 'active' => 'Chưa có quyền nào đang hiệu lực', 'history' => 'Chưa có lịch sử xử lý'][$tab] }}</p><p class="mt-1 text-sm text-slate-500">Yêu cầu mới xuất hiện khi nhân sự xin xem thông tin chủ nhà ở Kho bất động sản.</p></div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($rows as $row)
                    @php($state = $row->displayState())
                    <article class="space-y-3 p-4 sm:p-5">
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-slate-900">{{ $row->requester?->name ?: 'Nhân sự đã xóa' }}</h3>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700">{{ $row->listing?->code ?: 'SP-'.$row->listing_id }}</span><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $row->permission === 'document.view' ? 'bg-violet-100 text-violet-800' : 'bg-sky-100 text-sky-800' }}">{{ \App\Services\NovaAccessService::PERMISSIONS[$row->permission] ?? $row->permission }}</span>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ ['pending' => 'bg-amber-100 text-amber-900', 'active' => 'bg-emerald-100 text-emerald-800', 'expired' => 'bg-slate-100 text-slate-600', 'revoked' => 'bg-red-100 text-red-800', 'rejected' => 'bg-red-100 text-red-800', 'cancelled' => 'bg-slate-100 text-slate-600'][$state] ?? 'bg-slate-100 text-slate-600' }}">{{ ['pending' => 'Chờ duyệt', 'active' => 'Đang hiệu lực', 'expired' => 'Đã hết hạn', 'revoked' => 'Đã thu hồi', 'rejected' => 'Đã từ chối', 'cancelled' => 'Người gửi đã hủy'][$state] ?? $state }}</span>
                                </div>
                                <p class="mt-1 text-sm text-slate-600">{{ $row->listing?->title }}</p>
                                <dl class="mt-2 grid gap-x-6 gap-y-1 text-xs text-slate-600 sm:grid-cols-2">
                                    <div><dt class="inline font-medium">Mục đích: </dt><dd class="inline">{{ \App\Services\NovaAccessService::PURPOSES[$row->purpose] ?? $row->purpose }}</dd></div>
                                    <div><dt class="inline font-medium">Thời hạn xin: </dt><dd class="inline">{{ (\App\Services\NovaAccessService::DURATIONS + \App\Services\NovaAccessService::DOCUMENT_DURATIONS)[$row->duration_minutes] ?? $row->duration_minutes.' phút' }}</dd></div>
                                    <div><dt class="inline font-medium">Gửi lúc: </dt><dd class="inline">{{ $row->created_at->format('H:i d/m/Y') }}</dd></div>
                                    @if($row->expires_at)<div><dt class="inline font-medium">Hết hạn: </dt><dd class="inline">{{ $row->expires_at->format('H:i d/m/Y') }}</dd></div>@endif
                                    @if($row->reviewer)<div><dt class="inline font-medium">Người xử lý: </dt><dd class="inline">{{ $row->reviewer->name }}</dd></div>@endif
                                </dl>
                                <p class="mt-2 rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><span class="font-medium">Lý do: </span>{{ $row->reason }}</p>
                                @if($row->review_note)<p class="mt-1 text-xs text-slate-500">Ghi chú xử lý: {{ $row->review_note }}</p>@endif
                                @if($row->revoked_at)<p class="mt-1 text-xs text-red-700">Thu hồi {{ $row->revoked_at->format('H:i d/m/Y') }}{{ $row->revoker ? ' bởi '.$row->revoker->name : '' }}: {{ $row->revoke_reason }}</p>@endif
                            </div>
                            @if(in_array($state, ['pending', 'active'], true) && $actingOn !== $row->id)
                                <div class="flex shrink-0 flex-wrap gap-2">
                                    @if($state === 'pending')
                                        @if((int) $row->requester_id === (int) auth()->id())
                                            <span class="rounded-xl bg-slate-100 px-3 py-2 text-xs text-slate-600">Yêu cầu của chính bạn</span>
                                        @else
                                            <button type="button" wire:click="startAction({{ $row->id }})" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white">Xử lý</button>
                                        @endif
                                    @else
                                        <button type="button" wire:click="startAction({{ $row->id }})" class="min-h-11 rounded-xl border border-red-300 px-4 py-2 text-sm font-semibold text-red-700">Thu hồi</button>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @if($actingOn === $row->id)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <label class="block text-sm font-medium">{{ $state === 'active' ? 'Lý do thu hồi (bắt buộc)' : 'Ghi chú xử lý (bắt buộc khi từ chối)' }}<textarea wire:model="note" rows="2" maxlength="1000" class="mt-1 w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @if($state === 'pending')
                                        <button type="button" wire:click="decide({{ $row->id }}, 'approve')" wire:loading.attr="disabled" wire:confirm="Duyệt cấp quyền xem thông tin chủ nhà cho {{ $row->requester?->name }}?" class="min-h-11 rounded-xl bg-[#0f3d2e] px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">Duyệt</button>
                                        <button type="button" wire:click="decide({{ $row->id }}, 'reject')" wire:loading.attr="disabled" class="min-h-11 rounded-xl border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-60">Từ chối</button>
                                    @else
                                        <button type="button" wire:click="decide({{ $row->id }}, 'revoke')" wire:loading.attr="disabled" wire:confirm="Thu hồi quyền xem ngay lập tức?" class="min-h-11 rounded-xl bg-red-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">Thu hồi ngay</button>
                                    @endif
                                    <button type="button" wire:click="cancelAction" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold">Đóng</button>
                                </div>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="border-t border-slate-100 p-4">{{ $rows->links() }}</div>
        @endif
    </section>
</div>
