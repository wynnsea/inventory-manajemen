@props(['health'])

@php
    $segments = [
        ['label' => 'Stok Aman', 'hint' => 'di atas minimum', 'value' => $health['safe'], 'color' => '#4fd1a1'],
        ['label' => 'Menipis', 'hint' => 'di bawah / sama dengan minimum', 'value' => $health['low'], 'color' => '#ffc85c'],
        ['label' => 'Habis', 'hint' => 'stok 0', 'value' => $health['empty'], 'color' => '#f8897a'],
    ];
    $total = array_sum(array_column($segments, 'value'));
    $radius = 46;
    $circumference = 2 * M_PI * $radius;
    $gap = $total > 0 && count(array_filter($segments, fn (array $segment): bool => $segment['value'] > 0)) > 1 ? 3 : 0;
    $offset = 0;
@endphp

<section {{ $attributes->class(['bg-white rounded-3xl shadow-card p-5 sm:p-6']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <h2 class="text-lg font-bold text-ink">Kondisi Stok</h2>
            <span class="text-xs text-slate-400">{{ $total }} barang</span>
        </div>
        <a
            href="{{ route('orders.out-of-stock') }}"
            class="w-10 h-10 rounded-full bg-brand-600 hover:bg-brand-700 text-white flex items-center justify-center shrink-0 transition"
            title="Lihat Stok Habis"
            aria-label="Lihat Stok Habis"
        >
            <x-icon name="arrow-up-right" class="w-4 h-4" />
        </a>
    </div>

    <div class="mt-5 flex flex-col sm:flex-row items-center gap-6 sm:gap-8">
        <div class="relative w-44 h-44 shrink-0">
            <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" aria-hidden="true">
                <circle cx="60" cy="60" r="{{ $radius }}" fill="none" stroke="#eef1f6" stroke-width="22" />
                @foreach ($segments as $segment)
                    @continue($segment['value'] === 0)
                    @php
                        $length = $segment['value'] / $total * $circumference;
                    @endphp
                    <circle
                        cx="60" cy="60" r="{{ $radius }}" fill="none"
                        stroke="{{ $segment['color'] }}" stroke-width="22"
                        stroke-dasharray="{{ max(0.5, $length - $gap) }} {{ $circumference }}"
                        stroke-dashoffset="{{ -$offset }}"
                    />
                    @php
                        $offset += $length;
                    @endphp
                @endforeach
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-2xl font-bold text-ink">{{ $total > 0 ? round($health['safe'] / $total * 100) : 0 }}%</span>
                <span class="text-[11px] font-medium text-slate-400">stok aman</span>
            </div>
        </div>

        <ul class="w-full space-y-3">
            @foreach ($segments as $segment)
                <li class="flex items-center gap-3">
                    <span class="w-3 h-3 rounded-full shrink-0" style="background: {{ $segment['color'] }}"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-ink">{{ $segment['label'] }}</p>
                        <p class="text-[11px] text-slate-400 truncate">{{ $segment['hint'] }}</p>
                    </div>
                    <span class="text-sm font-bold text-ink">{{ $segment['value'] }}</span>
                    <span class="w-11 text-right text-xs font-semibold text-slate-400">{{ $total > 0 ? round($segment['value'] / $total * 100) : 0 }}%</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
