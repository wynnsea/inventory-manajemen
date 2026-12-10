@props(['href', 'active' => false, 'icon', 'count' => 0])

@php
    $label = trim(strip_tags((string) $slot));
@endphp

<a
    href="{{ $href }}"
    title="{{ $label }}"
    @if ($active) aria-current="page" @endif
    @class([
        'group relative flex items-center gap-3 h-11 px-3.5 rounded-xl text-[13px] transition-all duration-150 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0 lg:sidebar-collapsed:w-11 lg:sidebar-collapsed:mx-auto',
        'bg-brand-600 text-white font-semibold shadow-md shadow-brand-600/30' => $active,
        'text-slate-500 font-medium hover:text-ink hover:bg-canvas' => ! $active,
    ])
>
    <x-icon :name="$icon" class="w-5 h-5 shrink-0 transition-colors {{ $active ? 'text-white' : 'text-slate-400 group-hover:text-ink' }}" />
    <span class="truncate lg:sidebar-collapsed:hidden">{{ $slot }}</span>
    @if ($count > 0)
        <span
            data-sidebar-count
            @class([
                'ms-auto shrink-0 min-w-5 px-1.5 py-0.5 rounded-full text-center text-[10px] font-bold lg:sidebar-collapsed:absolute lg:sidebar-collapsed:-top-1 lg:sidebar-collapsed:-right-1.5 lg:sidebar-collapsed:ms-0 lg:sidebar-collapsed:ring-2 lg:sidebar-collapsed:ring-white',
                'bg-white text-brand-700' => $active,
                'bg-brand-600 text-white' => ! $active,
            ])
        >{{ $count }}</span>
    @endif
</a>
