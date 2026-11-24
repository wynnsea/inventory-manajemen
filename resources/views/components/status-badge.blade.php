@props(['variant'])

@php
    $variantClasses = match ($variant) {
        'ready' => ['badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500'],
        'needs-order' => ['badge' => 'bg-amber-50 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500'],
        'out-of-stock' => ['badge' => 'bg-rose-50 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500'],
        'on-order' => ['badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'dot' => 'bg-indigo-600 animate-pulse'],
        'cancelled' => ['badge' => 'bg-slate-100 text-slate-600 border-slate-200', 'dot' => 'bg-slate-400'],
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs font-semibold', $variantClasses['badge']]) }}>
    <span class="w-1.5 h-1.5 rounded-full {{ $variantClasses['dot'] }}"></span>
    {{ $slot }}
</span>
