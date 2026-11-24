@props(['href', 'active' => false, 'icon', 'count' => 0])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    @class([
        'group flex items-center gap-3 px-3.5 py-2.5 rounded-full text-[13px] transition-all duration-150',
        'bg-white text-slate-900 font-semibold shadow-xs ring-1 ring-slate-200/70' => $active,
        'text-slate-600 font-medium hover:text-slate-900 hover:bg-white/60' => ! $active,
    ])
>
    <x-icon :name="$icon" class="w-4 h-4 shrink-0 transition-colors {{ $active ? 'text-slate-900' : 'text-slate-400 group-hover:text-slate-600' }}" />
    <span class="truncate">{{ $slot }}</span>
    @if ($count > 0)
        <span
            data-sidebar-count
            @class([
                'ms-auto shrink-0 min-w-5 px-2 py-0.5 rounded-full text-center text-[11px] font-semibold',
                'bg-slate-900 text-white' => $active,
                'bg-white text-slate-700 ring-1 ring-slate-200/80 shadow-2xs' => ! $active,
            ])
        >{{ $count }}</span>
    @endif
</a>
