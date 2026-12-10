@props(['variant'])

@php
    $variantClasses = match ($variant) {
        'ready' => ['badge' => 'bg-emerald-50 text-emerald-700', 'dot' => 'bg-emerald-500'],
        'needs-order' => ['badge' => 'bg-amber-50 text-amber-700', 'dot' => 'bg-amber-500'],
        'out-of-stock' => ['badge' => 'bg-rose-50 text-rose-700', 'dot' => 'bg-rose-500'],
        'on-order' => ['badge' => 'bg-brand-50 text-brand-700', 'dot' => 'bg-brand-500 animate-pulse'],
        'cancelled' => ['badge' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-400'],
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold', $variantClasses['badge']]) }}>
    <span class="w-1.5 h-1.5 rounded-full {{ $variantClasses['dot'] }}"></span>
    {{ $slot }}
</span>
