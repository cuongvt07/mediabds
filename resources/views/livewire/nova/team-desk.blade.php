<div class="nova-mobile-usable mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8">
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <p class="text-xs font-medium text-[#C9A227]">Tổ chức · Cùng phát triển</p>
        <h2 class="mt-1 text-lg font-semibold text-[#0f3d2e]">Đội nhóm</h2>
        <p class="mt-1 text-xs text-slate-500">@if($isAdmin)Sơ đồ các nhóm và kết quả vận hành của từng thành viên.@elseif($showMetrics)Nhóm trực tiếp của bạn và kết quả vận hành của từng thành viên.@else Những người trong nhóm của bạn. Số liệu vận hành chỉ hiển thị cho trưởng nhóm và Admin.@endif</p>
    </section>

    @if($totals)
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Tổng quan đội nhóm">
            @foreach([['Thành viên', $totals['members'], 'bg-emerald-50 text-emerald-900'], ['Nguồn đã nộp', $totals['submitted'], 'bg-sky-50 text-sky-900'], ['Đã duyệt vào kho', $totals['admitted'], 'bg-amber-50 text-amber-900'], ['Việc trễ hạn', $totals['overdue'], $totals['overdue'] > 0 ? 'bg-red-50 text-red-800' : 'bg-slate-50 text-slate-700']] as [$label, $value, $tone])
                <article class="rounded-2xl p-4 {{ $tone }}"><p class="text-xs">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ number_format($value) }}</p></article>
            @endforeach
        </section>
    @endif

    @if($teams->isEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm"><p class="font-medium text-slate-700">{{ $showMetrics ? 'Chưa có nhóm nào đang hoạt động' : 'Bạn chưa thuộc nhóm nào' }}</p><p class="mt-1 text-sm text-slate-500">Quan hệ quản lý do Admin thiết lập trong mục Nhân sự.</p></section>
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex gap-1 overflow-x-auto border-b border-slate-100 p-2" role="tablist" aria-label="Chế độ xem đội nhóm">
                @foreach(['chart' => 'Sơ đồ nhóm', 'members' => 'Thành viên'] as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')" class="min-h-11 shrink-0 rounded-xl px-4 text-sm font-semibold {{ $tab === $key ? 'bg-[#0f3d2e] text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="space-y-6 p-4 sm:p-5">
                @foreach($teams as $team)
                    @php($leader = $team['leader'])
                    @if($tab === 'chart')
                        <article aria-label="Nhóm {{ $leader->user?->name }}">
                            <div class="mx-auto flex max-w-sm flex-col items-center rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#0f3d2e] font-bold text-[#E3C565]" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) collect(preg_split('/\s+/u', trim($leader->user?->name ?? 'N')))->last(), 0, 1)) }}</span>
                                <p class="mt-2 font-semibold text-slate-900">{{ $leader->user?->name }}</p>
                                <p class="text-xs text-slate-600">{{ $roleLabels[$leader->nova_role] ?? $leader->nova_role }} · {{ $leader->staff_code }}</p>
                                @if($team['leaderMetrics'])<p class="mt-1 text-xs text-slate-600">{{ $team['members']->count() }} thành viên</p>@endif
                            </div>
                            @if($team['members']->isNotEmpty())
                                <div class="mx-auto h-5 w-px bg-emerald-300" aria-hidden="true"></div>
                                <ul class="grid gap-3 border-t border-emerald-200 pt-4 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach($team['members'] as $member)
                                        <li class="rounded-2xl border border-slate-200 bg-white p-4 {{ (int) $member['id'] === (int) auth()->id() ? 'ring-2 ring-[#C9A227]' : '' }}">
                                            <div class="flex items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-bold text-[#0f3d2e]" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) collect(preg_split('/\s+/u', trim($member['name'])))->last(), 0, 1)) }}</span><div class="min-w-0"><p class="truncate font-medium text-slate-900">{{ $member['name'] }}@if((int) $member['id'] === (int) auth()->id()) <span class="text-xs text-[#a68119]">(bạn)</span>@endif</p><p class="text-xs text-slate-500">{{ $roleLabels[$member['role']] ?? $member['role'] }}</p></div></div>
                                            @if($member['metrics'])<dl class="mt-3 grid grid-cols-3 gap-2 text-center text-xs"><div class="rounded-lg bg-slate-50 p-2"><dt class="text-slate-500">Nguồn nộp</dt><dd class="mt-0.5 font-bold text-slate-900">{{ $member['metrics']['submitted'] }}</dd></div><div class="rounded-lg bg-amber-50 p-2"><dt class="text-slate-500">Vào kho</dt><dd class="mt-0.5 font-bold text-amber-900">{{ $member['metrics']['admitted'] }}</dd></div><div class="rounded-lg bg-sky-50 p-2"><dt class="text-slate-500">Khách</dt><dd class="mt-0.5 font-bold text-sky-900">{{ $member['metrics']['customers'] }}</dd></div></dl>@endif
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-3 text-center text-sm text-slate-500">Nhóm chưa có thành viên.</p>
                            @endif
                        </article>
                    @else
                        <article aria-label="Thành viên nhóm {{ $leader->user?->name }}">
                            <h3 class="font-semibold text-[#0f3d2e]">Nhóm {{ $leader->user?->name }}</h3>
                            @if($team['members']->isEmpty())<p class="mt-2 text-sm text-slate-500">Nhóm chưa có thành viên.</p>
                            @else
                                <div class="mt-2 overflow-x-auto"><table class="w-full min-w-[34rem] text-left text-sm"><thead class="text-xs uppercase text-slate-500"><tr><th class="py-2 pr-3 font-semibold">Thành viên</th><th class="px-3 font-semibold">Vai trò</th>@if($showMetrics)<th class="px-3 text-right font-semibold">Nguồn nộp</th><th class="px-3 text-right font-semibold">Vào kho</th><th class="px-3 text-right font-semibold">Khách</th><th class="px-3 text-right font-semibold">Việc mở</th><th class="pl-3 text-right font-semibold">Trễ hạn</th>@endif</tr></thead><tbody class="divide-y divide-slate-100">
                                    @foreach($team['members'] as $member)<tr><td class="py-3 pr-3 font-medium text-slate-900">{{ $member['name'] }}<span class="block text-xs font-normal text-slate-500">{{ $member['code'] }}</span></td><td class="px-3 text-slate-600">{{ $roleLabels[$member['role']] ?? $member['role'] }}</td>@if($member['metrics'])<td class="px-3 text-right">{{ $member['metrics']['submitted'] }}</td><td class="px-3 text-right font-semibold text-amber-900">{{ $member['metrics']['admitted'] }}</td><td class="px-3 text-right">{{ $member['metrics']['customers'] }}</td><td class="px-3 text-right">{{ $member['metrics']['openTasks'] }}</td><td class="pl-3 text-right {{ $member['metrics']['overdue'] > 0 ? 'font-semibold text-red-700' : '' }}">{{ $member['metrics']['overdue'] }}</td>@endif</tr>@endforeach
                                </tbody></table></div>
                            @endif
                        </article>
                    @endif
                @endforeach
            </div>
        </section>

        @if($ranking->isNotEmpty())
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Bảng xếp hạng">
                <h3 class="font-semibold text-[#0f3d2e]">Bảng xếp hạng · sản phẩm đã duyệt vào kho</h3>
                <ol class="mt-3 space-y-3">
                    @foreach($ranking as $i => $member)
                        <li class="flex items-center gap-3 text-sm"><span class="w-6 text-center font-bold {{ $i === 0 ? 'text-[#a68119]' : 'text-slate-400' }}">{{ $i + 1 }}</span><span class="w-36 shrink-0 truncate text-slate-800 sm:w-52">{{ $member['name'] }}</span><span class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full bg-gradient-to-r from-[#0f3d2e] to-[#2f9a6f]" style="width: {{ max(3, round(($member['metrics']['admitted'] ?? 0) / $rankMax * 100)) }}%"></span></span><span class="w-8 text-right font-semibold text-slate-900">{{ $member['metrics']['admitted'] ?? 0 }}</span></li>
                    @endforeach
                </ol>
            </section>
        @endif
    @endif
</div>
