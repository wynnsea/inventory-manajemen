@props(['href', 'label', 'value', 'caption', 'dot', 'highlight' => false])

@php
    $pill = match ($dot) {
        'bg-emerald-500' => 'bg-emerald-100 text-emerald-700',
        'bg-rose-500' => 'bg-rose-100 text-rose-700',
        'bg-amber-500' => 'bg-amber-100 text-amber-700',
        'bg-indigo-500' => 'bg-brand-100 text-brand-700',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'group flex flex-col justify-between gap-4 sm:gap-5 p-4 sm:p-5 rounded-3xl transition-all duration-150 hover:-translate-y-0.5',
        'bg-brand-600 text-white shadow-lg shadow-brand-600/30' => $highlight,
        'bg-white text-ink shadow-card' => ! $highlight,
    ]) }}
>
    <div class="flex items-start justify-between gap-3">
        <span @class(['text-sm font-semibold', 'text-white/85' => $highlight, 'text-slate-600' => ! $highlight])>{{ $label }}</span>
        <span @class([
            'w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-colors',
            'bg-white text-brand-600' => $highlight,
            'bg-canvas text-slate-500 group-hover:bg-brand-600 group-hover:text-white' => ! $highlight,
        ])>
            <x-icon name="arrow-up-right" class="w-4 h-4" />
        </span>
    </div>

    <div>
        <div class="text-3xl font-bold tracking-tight">{{ $value }}</div>
        <div @class(['mt-2 inline-flex max-w-full items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold', 'bg-white/15 text-white' => $highlight, $pill => ! $highlight])>
            <span @class(['w-1.5 h-1.5 rounded-full shrink-0', 'bg-white' => $highlight, $dot => ! $highlight])></span>
            <span class="truncate">{{ $caption }}</span>
        </div>
    </div>
</a>
