<div class="{{ $depth > 0 ? 'ml-4 border-l-2 border-emerald-100 pl-4 sm:ml-8 sm:pl-6' : '' }} py-2">
    <article class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div><p class="font-semibold text-slate-800">{{ $node->user?->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $node->staff_code }} · {{ $roleLabels[$node->nova_role] ?? $node->nova_role }}</p></div>
        <span class="self-start rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $node->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">{{ $statusLabels[$node->status] ?? $node->status }}</span>
    </article>
    @foreach($childrenByRecruiter->get($node->user_id, collect()) as $child)
        @include('livewire.nova._recruitment-node', ['node' => $child, 'childrenByRecruiter' => $childrenByRecruiter, 'roleLabels' => $roleLabels, 'statusLabels' => $statusLabels, 'depth' => $depth + 1])
    @endforeach
</div>
