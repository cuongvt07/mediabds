<section class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#C9A227]">Tổ chức NOVA Living</p>
            <h2 class="mt-2 text-2xl font-semibold text-[#0f3d2e]">Quản trị nhân sự</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Theo dõi tuyến quản lý, nguồn tuyển dụng và trạng thái tài khoản trên cùng hồ sơ nhân sự.</p>
        </div>
        <a href="{{ route('nova.staff.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0f3d2e] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0a3023] focus:outline-none focus:ring-4 focus:ring-emerald-800/20">
            <x-nova-icon name="icon-them-moi" class="h-5 w-5"/> Thêm nhân sự mới
        </a>
    </div>

    @if (session('nova_success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('nova_success') }}</div>
    @endif
    @if ($actionError)
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $actionError }}</div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
        <div class="rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><p class="text-sm text-slate-500">Tổng hồ sơ</p><p class="mt-2 text-3xl font-semibold text-[#0f3d2e]">{{ $profiles->count() }}</p></div>
        @foreach($statusLabels as $statusKey => $statusLabel)
            @php($statusTone = ['pending_approval' => 'text-amber-700', 'training' => 'text-sky-700', 'active' => 'text-emerald-700', 'suspended' => 'text-orange-700', 'ended' => 'text-slate-600'][$statusKey] ?? 'text-slate-700')
            <div class="rounded-2xl border border-emerald-900/10 bg-white p-4 shadow-sm"><p class="text-sm text-slate-500">{{ $statusLabel }}</p><p class="mt-2 text-3xl font-semibold {{ $statusTone }}">{{ $statusCounts->get($statusKey, 0) }}</p></div>
        @endforeach
    </div>

    <div class="rounded-2xl border border-emerald-900/10 bg-white shadow-sm">
        <div class="flex gap-1 overflow-x-auto border-b border-slate-100 px-3 pt-3 sm:px-5">
            @foreach(['management' => ['Cây quản lý', 'icon-to-chuc-mang-luoi'], 'recruitment' => ['Cây tuyển dụng', 'icon-to-chuc-mang-luoi'], 'list' => ['Danh sách', 'icon-nhan-su']] as $key => [$label, $icon])
                @php($tabIconPath = 'nova/thuong_hieu_ui/icons_svg/' . $icon . '.svg')
                <button type="button" wire:click="selectTab('{{ $key }}')" @class([
                    'inline-flex shrink-0 items-center gap-2 rounded-t-xl px-4 py-3 text-sm font-semibold transition',
                    'bg-[#0f3d2e] text-white' => $tab === $key,
                    'text-slate-500 hover:bg-emerald-50 hover:text-[#0f3d2e]' => $tab !== $key,
                ])>@if(is_file(public_path($tabIconPath)))<img src="{{ asset($tabIconPath) }}" alt="" class="h-4 w-4">@endif {{ $label }}</button>
            @endforeach
        </div>

        @if(in_array($tab, ['management', 'recruitment'], true))
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-3 sm:px-6">
                <label class="w-full max-w-xs text-xs font-medium text-slate-600">Trạng thái trong cây tổ chức
                    <select wire:model.live="statusFilter" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 bg-white text-sm"><option value="">{{ $tab === 'management' ? 'Nhân sự đang hoạt động' : 'Tất cả trạng thái' }}</option>@foreach($statusLabels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                </label>
                <div class="flex items-center gap-3 text-xs text-slate-500"><span>{{ $statusFilter === '' ? ($tab === 'management' ? 'Đang xem trưởng nhóm và thành viên hoạt động.' : 'Đang xem toàn bộ hồ sơ theo tuyến tuyển dụng.') : 'Đang lọc theo trạng thái: ' . ($statusLabels[$statusFilter] ?? $statusFilter) }}</span>@if($statusFilter !== '')<button type="button" wire:click="$set('statusFilter', '')" class="min-h-11 rounded-lg border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700">Xóa lọc</button>@endif</div>
            </div>
        @endif

        @if($tab === 'management')
            <div class="space-y-6 p-4 sm:p-6">
                <div class="rounded-2xl border border-emerald-900/10 bg-[#f5f8f6] p-5 text-center sm:p-7">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#0f3d2e] text-sm font-bold text-[#E3C565]">A</div>
                    <p class="mt-3 text-xs font-bold uppercase tracking-wider text-[#C9A227]">Quản trị toàn hệ thống</p>
                    <h3 class="mt-1 text-lg font-semibold text-[#0f3d2e]">{{ auth()->user()->name }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ auth()->user()->novaStaffProfile->staff_code }} · ADMIN</p>
                </div>

                <div class="grid gap-5 xl:grid-cols-2">
                    @foreach([
                        ['role' => 'team_lead_ctv', 'title' => 'Nhánh CTV', 'branch' => 'ctv'],
                        ['role' => 'team_lead_expert', 'title' => 'Nhánh CG', 'branch' => 'expert'],
                    ] as $branch)
                        <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">{{ $branch['title'] }}</p><h3 class="mt-1 text-lg font-semibold text-[#0f3d2e]">{{ $branch['branch'] === 'ctv' ? 'Trưởng phòng CTV' : 'Trưởng phòng CG' }}</h3></div>
                                @php($branchLeaders = $teamLeads->where('nova_role', $branch['role']))
                                @php($branchMemberCount = $branchLeaders->sum(fn($person) => $assignments->get($person->user_id, collect())->filter(fn($rel) => $rel->staffProfile && ($statusFilter === '' ? $rel->staffProfile->status === 'active' : $rel->staffProfile->status === $statusFilter))->count()))
                                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">{{ $branchLeaders->count() }} nhóm · {{ $branchMemberCount }} thành viên khớp lọc</span>
                            </div>

                            @php($leaders = $branchLeaders)
                            @forelse($leaders as $leader)
                                @php($directReports = $assignments->get($leader->user_id, collect())->filter(fn($rel) => $rel->staffProfile && ($statusFilter === '' ? $rel->staffProfile->status === 'active' : $rel->staffProfile->status === $statusFilter)))
                                <button type="button" wire:click="showDirectReports({{ $leader->user_id }})" class="mb-3 w-full rounded-xl border px-4 py-4 text-left transition {{ $selectedManagerId === $leader->user_id ? 'border-[#C9A227] bg-amber-50/50' : 'border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/40' }}">
                                    <span class="flex flex-wrap items-center justify-between gap-3">
                                        <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $leader->status === 'active' ? 'bg-emerald-100 text-emerald-800' : ($leader->status === 'ended' ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-900') }}">{{ $statusLabels[$leader->status] ?? $leader->status }}</span>
                                        <span><span class="block font-semibold text-slate-800">{{ $leader->user?->name }}</span><span class="mt-1 block text-xs text-slate-500">{{ $leader->staff_code }} · {{ $roleLabels[$leader->nova_role] ?? $leader->nova_role }}</span></span>
                                        <span class="text-right"><span class="block text-xs text-slate-500">{{ $statusFilter === '' ? 'Thành viên hoạt động' : 'Thành viên ' . ($statusLabels[$statusFilter] ?? $statusFilter) }}</span><span class="font-semibold text-[#0f3d2e]">{{ $directReports->count() }}</span></span>
                                    </span>
                                </button>
                            @empty
                                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Chưa có trưởng nhóm trong nhánh này.</div>
                            @endforelse
                        </section>
                    @endforeach
                </div>

                @if($selectedManagerId)
                    @php($selectedAssignments = $assignments->get($selectedManagerId, collect())->filter(fn($rel) => $rel->staffProfile && ($statusFilter === '' ? $rel->staffProfile->status === 'active' : $rel->staffProfile->status === $statusFilter)))
                    <section class="rounded-2xl border border-amber-200 bg-amber-50/40 p-4 sm:p-5">
                        <div class="mb-4 flex items-center justify-between"><h3 class="font-semibold text-amber-950">Nhân sự trực thuộc</h3><span class="text-xs text-amber-900/70">{{ $selectedAssignments->count() }} thành viên</span></div>
                        @forelse($selectedAssignments as $assignment)
                            <div class="flex flex-col gap-2 border-t border-amber-900/10 py-3 first:border-0 sm:flex-row sm:items-center sm:justify-between">
                                <div><p class="font-medium text-slate-800">{{ $assignment->staff?->name }}</p><p class="text-xs text-slate-500">{{ $assignment->staffProfile?->staff_code }} · {{ $roleLabels[$assignment->staffProfile?->nova_role] ?? '' }}</p></div>
                                @if($assignment->staffProfile && in_array($assignment->staffProfile->nova_role, ['ctv', 'expert'], true))<button type="button" wire:click="openTransfer({{ $assignment->staff_user_id }})" class="self-start text-sm font-semibold text-[#0f3d2e] hover:underline">Chuyển quản lý</button>@endif
                            </div>
                        @empty
                            <p class="rounded-xl bg-white/70 px-4 py-6 text-center text-sm text-slate-500">Trưởng nhóm chưa có nhân sự trực thuộc.</p>
                        @endforelse
                    </section>
                @endif
            </div>
        @elseif($tab === 'recruitment')
            <div class="p-4 sm:p-6">
                <div class="mb-5"><h3 class="font-semibold text-[#0f3d2e]">Tuyến tuyển dụng gốc</h3><p class="mt-1 text-sm text-slate-500">Quan hệ này được giữ cố định khi thay đổi quản lý.</p></div>
                @forelse($recruitmentRoots as $root)
                    @include('livewire.nova._recruitment-node', ['node' => $root, 'childrenByRecruiter' => $childrenByRecruiter, 'roleLabels' => $roleLabels, 'statusLabels' => $statusLabels, 'depth' => 0])
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-12 text-center"><p class="font-medium text-slate-700">Chưa có tuyến tuyển dụng</p><p class="mt-2 text-sm text-slate-500">Hồ sơ sẽ xuất hiện tại đây khi ghi nhận người tuyển dụng gốc.</p></div>
                @endforelse
            </div>
        @else
            <div class="p-4 sm:p-6">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><h3 class="font-semibold text-[#0f3d2e]">Danh sách nhân sự</h3><p class="mt-1 text-sm text-slate-500">{{ $filteredProfiles->count() }} / {{ $profiles->count() }} hồ sơ phù hợp · lọc theo tên, mã, vai trò hoặc trạng thái.</p></div>
                    <div class="grid w-full gap-2 sm:grid-cols-3 sm:max-w-3xl">
                        <div class="relative"><x-nova-icon name="icon-tim-kiem" class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-slate-400"/><input type="search" wire:model.live.debounce.300ms="search" aria-label="Tìm nhân sự" placeholder="Tìm tên, mã hoặc điện thoại" class="min-h-11 w-full rounded-xl border border-slate-300 py-2.5 pl-10 pr-4 text-sm outline-none focus:border-[#276c4b] focus:ring-4 focus:ring-emerald-800/10"></div>
                        <select wire:model.live="roleFilter" aria-label="Lọc theo vai trò" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="">Tất cả vai trò</option>@foreach($roleLabels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                        <select wire:model.live="statusFilter" aria-label="Lọc theo trạng thái" class="min-h-11 rounded-xl border-slate-300 text-sm"><option value="">Tất cả trạng thái</option>@foreach($statusLabels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                        @if($search !== '' || $roleFilter !== '' || $statusFilter !== '')<button type="button" wire:click="clearStaffFilters" class="min-h-11 rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 sm:col-span-3 sm:justify-self-end">Xóa bộ lọc</button>@endif
                    </div>
                </div>

                <div class="space-y-3 md:hidden">
                    @forelse($filteredProfiles as $profile)
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex items-start justify-between gap-3"><div><p class="font-semibold text-slate-800">{{ $profile->user?->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $profile->staff_code }} · {{ $roleLabels[$profile->nova_role] ?? $profile->nova_role }}</p></div><span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $profile->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">{{ $statusLabels[$profile->status] ?? $profile->status }}</span></div>
                            <p class="mt-3 text-sm text-slate-500">{{ $profile->user?->phone }}</p>
                            @if($profile->recruiter)<p class="mt-1 text-xs text-slate-500">Người tuyển dụng: {{ $profile->recruiter->name }}</p>@endif
                            <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-100 pt-3">
                                @if(in_array($profile->nova_role, ['ctv', 'expert'], true) && in_array($profile->status, ['active', 'training'], true))<button type="button" wire:click="openTransfer({{ $profile->user_id }})" class="text-xs font-semibold text-[#0f3d2e]">{{ $profile->status === 'training' ? 'Gán quản lý' : 'Chuyển quản lý' }}</button>@endif
                                @if($profile->status === 'pending_approval')<button type="button" wire:click="changeStatus({{ $profile->user_id }}, 'training')" class="text-xs font-semibold text-amber-800">Duyệt &amp; chuyển đào tạo</button>@endif
                                @if($profile->status === 'training' || $profile->status === 'suspended')<button type="button" wire:click="changeStatus({{ $profile->user_id }}, 'active')" class="text-xs font-semibold text-emerald-700">Kích hoạt</button>@endif
                                @if(in_array($profile->status, ['active', 'training', 'suspended'], true) && $profile->nova_role !== 'admin' && $profile->user_id !== auth()->id())<button type="button" wire:click="openHandover({{ $profile->user_id }})" class="text-xs font-semibold text-amber-800">Bàn giao & khóa/kết thúc</button>@endif
                                @if($profile->user_id !== auth()->id() && in_array($profile->status, ['active', 'training', 'suspended'], true))@if($profile->password_change_required_at)<span class="text-xs font-semibold text-slate-500">Đang chờ đổi mật khẩu</span>@else<button type="button" wire:click="openPasswordRequirement({{ $profile->user_id }})" class="text-xs font-semibold text-slate-700 underline">Buộc đổi mật khẩu</button>@endif@endif
                            </div>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-sm text-slate-500">Không tìm thấy nhân sự phù hợp.</div>
                    @endforelse
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-[#f5f8f6] text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Nhân sự</th><th class="px-4 py-3">Vai trò</th><th class="px-4 py-3">Quản lý hiện tại</th><th class="px-4 py-3">Tuyển dụng bởi</th><th class="px-4 py-3">Trạng thái</th><th class="px-4 py-3">Thao tác</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($filteredProfiles as $profile)
                                @php($currentAssignment = $profile->user?->novaManagementAssignments?->where('status', 'active')?->whereNull('effective_until')?->first())
                                <tr><td class="px-4 py-4"><p class="font-semibold text-slate-800">{{ $profile->user?->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $profile->staff_code }} · {{ $profile->user?->phone }}</p></td><td class="px-4 py-4">{{ $roleLabels[$profile->nova_role] ?? $profile->nova_role }}</td><td class="px-4 py-4 text-slate-600">{{ $currentAssignment?->manager?->name ?? '—' }}</td><td class="px-4 py-4 text-slate-600">{{ $profile->recruiter?->name ?? '—' }}</td><td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $profile->status === 'active' ? 'bg-emerald-100 text-emerald-800' : ($profile->status === 'ended' ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-900') }}">{{ $statusLabels[$profile->status] ?? $profile->status }}</span></td><td class="px-4 py-4"><div class="flex flex-wrap gap-3">
                                    @if(in_array($profile->nova_role, ['ctv', 'expert'], true) && in_array($profile->status, ['active', 'training'], true))<button type="button" wire:click="openTransfer({{ $profile->user_id }})" class="text-xs font-semibold text-[#0f3d2e]">{{ $profile->status === 'training' ? 'Gán quản lý' : 'Điều chuyển' }}</button>@endif
                                    @if($profile->status === 'pending_approval')<button type="button" wire:click="changeStatus({{ $profile->user_id }}, 'training')" class="text-xs font-semibold text-amber-800">Duyệt &amp; chuyển đào tạo</button>@endif
                                    @if($profile->status === 'training' || $profile->status === 'suspended')<button type="button" wire:click="changeStatus({{ $profile->user_id }}, 'active')" class="text-xs font-semibold text-emerald-700">Kích hoạt</button>@endif
                                    @if(in_array($profile->status, ['active', 'training', 'suspended'], true) && $profile->nova_role !== 'admin' && $profile->user_id !== auth()->id())<button type="button" wire:click="openHandover({{ $profile->user_id }})" class="text-xs font-semibold text-amber-800">Bàn giao & khóa/kết thúc</button>@endif
                                @if($profile->user_id !== auth()->id() && in_array($profile->status, ['active', 'training', 'suspended'], true))@if($profile->password_change_required_at)<span class="text-xs font-semibold text-slate-500">Đang chờ đổi mật khẩu</span>@else<button type="button" wire:click="openPasswordRequirement({{ $profile->user_id }})" class="text-xs font-semibold text-slate-700 underline">Buộc đổi mật khẩu</button>@endif@endif
                                </div></td></tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">Không tìm thấy nhân sự phù hợp.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    @if($showTransferModal)
        @php($transferProfile = $profiles->firstWhere('user_id', $transferStaffUserId))
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/50 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="transfer-title">
            <div class="w-full max-w-lg rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-7">
                <div class="flex items-start justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Lịch sử tổ chức</p><h2 id="transfer-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Chuyển quản lý</h2></div><button type="button" wire:click="$set('showTransferModal', false)" aria-label="Đóng" class="rounded-lg px-3 py-1 text-xl text-slate-500 hover:bg-slate-100">×</button></div>
                <p class="mt-3 text-sm text-slate-600">{{ $transferProfile?->user?->name }} · {{ $transferProfile?->staff_code }}</p>
                <div class="mt-5 space-y-4">
                    <div><label for="nova-new-manager" class="mb-1.5 block text-sm font-medium text-slate-700">Trưởng nhóm mới</label><select id="nova-new-manager" wire:model="newManagerUserId" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-[#276c4b] focus:outline-none"><option value="">Chọn trưởng nhóm</option>@foreach($activeTeamLeads->where('nova_role', $transferProfile?->nova_role === 'expert' ? 'team_lead_expert' : 'team_lead_ctv') as $manager)<option value="{{ $manager->user_id }}">{{ $manager->user?->name }} · {{ $manager->staff_code }}</option>@endforeach</select>@error('newManagerUserId')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="nova-transfer-reason" class="mb-1.5 block text-sm font-medium text-slate-700">Lý do điều chuyển</label><textarea id="nova-transfer-reason" wire:model="transferReason" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm focus:border-[#276c4b] focus:outline-none" placeholder="Ghi nhận lý do để lưu trong lịch sử"></textarea>@error('transferReason')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    @if($actionError)<p role="alert" class="text-sm text-red-700">{{ $actionError }}</p>@endif
                </div>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><button type="button" wire:click="$set('showTransferModal', false)" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700">Hủy</button><button type="button" wire:click="saveTransfer" wire:loading.attr="disabled" class="rounded-xl bg-[#0f3d2e] px-5 py-3 text-sm font-semibold text-white disabled:opacity-60">Lưu điều chuyển</button></div>
            </div>
        </div>
    @endif

    @if($showHandoverModal)
        @php($handoverProfile = $profiles->firstWhere('user_id', $handoverStaffUserId))
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/60 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="handover-title">
            <section class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-7">
                <header class="flex items-start justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Bàn giao nghiệp vụ</p><h2 id="handover-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Bàn giao trước khi thay đổi trạng thái</h2></div><button type="button" wire:click="$set('showHandoverModal', false)" aria-label="Đóng" class="rounded-lg px-3 py-1 text-xl text-slate-500 hover:bg-slate-100">×</button></header>
                <p class="mt-3 text-sm text-slate-600">{{ $handoverProfile?->user?->name }} · {{ $handoverProfile?->staff_code }}. Khách, hồ sơ nguồn đang phụ trách, công việc chưa hoàn thành và nhắc việc chưa đọc sẽ chuyển sang người nhận. Người lấy nguồn gốc và lịch sử thao tác được giữ nguyên.</p>
                <div class="mt-5 space-y-4">
                    <div><label for="nova-handover-recipient" class="mb-1.5 block text-sm font-medium text-slate-700">Người nhận bàn giao</label><select id="nova-handover-recipient" wire:model="handoverRecipientUserId" class="min-h-11 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"><option value="">Chọn nhân sự đang hoạt động</option>@foreach($activeProfiles->where('user_id', '!=', $handoverStaffUserId) as $recipient)<option value="{{ $recipient->user_id }}">{{ $recipient->user?->name }} · {{ $recipient->staff_code }} · {{ $roleLabels[$recipient->nova_role] ?? $recipient->nova_role }}</option>@endforeach</select>@error('handoverRecipientUserId')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label for="nova-handover-status" class="mb-1.5 block text-sm font-medium text-slate-700">Trạng thái sau bàn giao</label><select id="nova-handover-status" wire:model="handoverTargetStatus" class="min-h-11 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"><option value="suspended">Tạm khóa NOVA</option><option value="ended">Ngừng hợp tác</option></select></div>
                    <div><label for="nova-handover-reason" class="mb-1.5 block text-sm font-medium text-slate-700">Lý do bàn giao</label><textarea id="nova-handover-reason" wire:model="handoverReason" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm" placeholder="Ghi lý do để lưu trong nhật ký kiểm toán"></textarea>@error('handoverReason')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
                    @if($actionError)<p role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ $actionError }}</p>@endif
                </div>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><button type="button" wire:click="$set('showHandoverModal', false)" class="min-h-11 rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700">Hủy</button><button type="button" wire:click="saveHandover" wire:loading.attr="disabled" class="min-h-11 rounded-xl bg-[#0f3d2e] px-5 py-3 text-sm font-semibold text-white disabled:opacity-60">Bàn giao và xác nhận</button></div>
            </section>
        </div>
    @endif

    @if($showPasswordModal)
        @php($passwordProfile = $profiles->firstWhere('user_id', $passwordStaffUserId))
        <div class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/60 p-0 sm:items-center sm:p-5" role="dialog" aria-modal="true" aria-labelledby="password-title">
            <section class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-7">
                <header class="flex items-start justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-wider text-[#C9A227]">Bảo mật tài khoản</p><h2 id="password-title" class="mt-1 text-xl font-semibold text-[#0f3d2e]">Buộc đổi mật khẩu</h2></div><button type="button" wire:click="$set('showPasswordModal', false)" aria-label="Đóng" class="rounded-lg px-3 py-1 text-xl text-slate-500 hover:bg-slate-100">×</button></header>
                <p class="mt-3 text-sm text-slate-600">{{ $passwordProfile?->user?->name }} · {{ $passwordProfile?->staff_code }}. Ở lần tải trang tiếp theo, người này chỉ vào được Hồ sơ cá nhân cho đến khi đặt mật khẩu mới. Họ không bị đăng xuất và mật khẩu hiện tại không bị thay đổi.</p>
                <div class="mt-5 space-y-4">
                    <div><label for="nova-password-reason" class="mb-1.5 block text-sm font-medium text-slate-700">Lý do (lưu vào nhật ký kiểm toán)</label><textarea id="nova-password-reason" wire:model="passwordReason" rows="3" maxlength="1000" class="w-full rounded-xl border border-slate-300 px-3 py-3 text-sm" placeholder="Ví dụ: nghi lộ mật khẩu, mật khẩu do admin đặt lâu ngày"></textarea></div>
                    @if($actionError)<p role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ $actionError }}</p>@endif
                </div>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><button type="button" wire:click="$set('showPasswordModal', false)" class="min-h-11 rounded-xl border border-slate-300 px-4 py-3 text-sm font-semibold text-slate-700">Hủy</button><button type="button" wire:click="savePasswordRequirement" wire:loading.attr="disabled" class="min-h-11 rounded-xl bg-[#0f3d2e] px-5 py-3 text-sm font-semibold text-white disabled:opacity-60">Xác nhận buộc đổi</button></div>
            </section>
        </div>
    @endif
</section>
