@props(['href', 'label', 'value', 'caption', 'dot', 'icon' => null])

@php
    $theme = match ($dot) {
        'bg-emerald-500' => [
            'card' => 'bg-gradient-to-r from-emerald-50/90 via-teal-50/50 to-slate-50/80 border-emerald-100/90 hover:border-emerald-200',
            'icon_text' => 'text-emerald-600',
            'default_icon' => 'box',
        ],
        'bg-rose-500' => [
            'card' => 'bg-gradient-to-r from-rose-50/90 via-pink-50/50 to-slate-50/80 border-rose-100/90 hover:border-rose-200',
            'icon_text' => 'text-rose-600',
            'default_icon' => 'warning',
        ],
        'bg-amber-500' => [
            'card' => 'bg-gradient-to-r from-amber-50/90 via-orange-50/40 to-slate-50/80 border-amber-100/90 hover:border-amber-200',
            'icon_text' => 'text-amber-600',
            'default_icon' => 'cart',
        ],
        'bg-indigo-500' => [
            'card' => 'bg-gradient-to-r from-indigo-50/90 via-blue-50/50 to-slate-50/80 border-indigo-100/90 hover:border-indigo-200',
            'icon_text' => 'text-indigo-600',
            'default_icon' => 'truck',
        ],
        default => [
            'card' => 'bg-white border-slate-200/80 hover:border-slate-300',
            'icon_text' => 'text-blue-600',
            'default_icon' => 'grid',
        ],
    };
    $resolvedIcon = $icon ?? $theme['default_icon'];
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class(['group flex items-center gap-3.5 p-4 sm:px-5 sm:py-4 rounded-2xl border shadow-2xs hover:shadow-sm transition-all duration-150', $theme['card']]) }}
>
    <div class="relative w-11 h-11 rounded-full bg-white shadow-xs ring-1 ring-slate-900/5 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
        <x-icon :name="$resolvedIcon" class="w-5 h-5 {{ $theme['icon_text'] }}" />
        <span class="absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white {{ $dot }}"></span>
    </div>

    <div class="min-w-0 flex-1">
        <div class="text-xs font-medium text-slate-500 truncate">{{ $label }}</div>
        <div class="mt-0.5 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
            <span class="text-2xl font-bold tracking-tight text-slate-900">{{ $value }}</span>
            <span class="text-xs text-slate-500 truncate">{{ $caption }}</span>
        </div>
    </div>
</a>
