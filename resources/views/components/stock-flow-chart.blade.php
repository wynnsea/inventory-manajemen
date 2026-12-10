@props(['days'])

@php
    $peakValue = max(1, (int) $days->max(fn (array $day): int => max($day['in'], $day['out'])));
    $axisMax = max(4, (int) ceil($peakValue / 4) * 4);
    $totalIn = $days->sum('in');
    $totalOut = $days->sum('out');
    $lastIndex = $days->count() - 1;
    $gridSteps = [1, 0.75, 0.5, 0.25, 0];
@endphp

<section {{ $attributes->class(['bg-white rounded-3xl shadow-card p-5 sm:p-6 flex flex-col']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <h2 class="text-lg font-bold text-ink">Stok Masuk &amp; Keluar</h2>
            <span class="text-xs text-slate-400">7 hari terakhir</span>
        </div>

        <a
            href="{{ route('items.index') }}"
            class="w-10 h-10 rounded-full bg-brand-600 hover:bg-brand-700 text-white flex items-center justify-center shrink-0 transition"
            title="Lihat Data Barang"
            aria-label="Lihat Data Barang"
        >
            <x-icon name="arrow-up-right" class="w-4 h-4" />
        </a>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs" aria-hidden="true">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-brand-50 text-brand-700 font-semibold">
            <span class="w-2 h-2 rounded-full bg-brand-600"></span>
            Masuk {{ $totalIn }}
        </span>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-canvas text-slate-600 font-semibold">
            <span class="w-2 h-2 rounded-full bg-brand-200"></span>
            Keluar {{ $totalOut }}
        </span>
    </div>

    <div class="mt-auto pt-6 flex gap-3 h-64" aria-hidden="true">
        <div class="relative w-6 shrink-0 text-right text-[11px] font-medium leading-none text-slate-400 mb-7">
            @foreach ($gridSteps as $step)
                <span class="absolute right-0 -translate-y-1/2" style="top: {{ (1 - $step) * 100 }}%">{{ round($axisMax * $step) }}</span>
            @endforeach
        </div>

        <div class="flex-1 min-w-0 flex flex-col">
            <div class="relative flex-1">
                @foreach ($gridSteps as $step)
                    <div class="absolute inset-x-0 border-t {{ $step === 0 ? 'border-slate-200' : 'border-dashed border-slate-100' }}" style="top: {{ (1 - $step) * 100 }}%"></div>
                @endforeach

                @if ($totalIn + $totalOut === 0)
                    <div class="absolute inset-0 z-10 flex items-center justify-center">
                        <span class="px-4 py-2 rounded-full bg-white/90 ring-1 ring-slate-100 shadow-card text-xs font-medium text-slate-500">
                            Belum ada stok masuk atau keluar dalam 7 hari terakhir
                        </span>
                    </div>
                @endif

                <div class="relative h-full flex gap-2 sm:gap-3">
                    @foreach ($days as $index => $day)
                        <div
                            x-data="{ hovered: false }"
                            @mouseenter="hovered = true"
                            @mouseleave="hovered = false"
                            class="relative flex-1 h-full flex items-end justify-center gap-1"
                        >
                            @foreach (['in' => 'bg-brand-600', 'out' => 'bg-brand-200'] as $series => $color)
                                <div
                                    class="flex-1 max-w-6 rounded-t-lg transition-all duration-200 {{ $color }}"
                                    style="height: {{ $day[$series] > 0 ? max(4, round($day[$series] / $axisMax * 100, 1)) . '%' : '3px' }}; opacity: {{ $day[$series] > 0 ? '1' : '0.35' }};"
                                ></div>
                            @endforeach

                            <div
                                x-show="hovered"
                                x-cloak
                                @class([
                                    'pointer-events-none absolute bottom-full mb-2 z-10 whitespace-nowrap rounded-xl bg-ink px-3 py-2 text-[11px] text-white shadow-lg',
                                    'left-0' => $index === 0,
                                    'right-0' => $index === $lastIndex,
                                    'left-1/2 -translate-x-1/2' => $index !== 0 && $index !== $lastIndex,
                                ])
                            >
                                <div class="font-bold">{{ $day['date']->translatedFormat('l, d M') }}</div>
                                <div class="mt-1 flex items-center gap-1.5 text-white/80">
                                    <span class="w-2 h-2 rounded-full bg-brand-400"></span>
                                    Masuk <span class="font-bold text-white">{{ $day['in'] }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-white/80">
                                    <span class="w-2 h-2 rounded-full bg-brand-200"></span>
                                    Keluar <span class="font-bold text-white">{{ $day['out'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="h-7 pt-2.5 flex gap-2 sm:gap-3">
                @foreach ($days as $day)
                    <div @class([
                        'flex-1 text-center text-[11px] uppercase tracking-wide',
                        'font-bold text-brand-600' => $day['date']->isToday(),
                        'font-medium text-slate-400' => ! $day['date']->isToday(),
                    ])>
                        {{ $day['date']->isToday() ? 'Hari ini' : $day['date']->translatedFormat('j M') }}
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <table data-stock-flow-table class="sr-only">
        <caption>Stok masuk dan keluar per hari, 7 hari terakhir</caption>
        <thead>
            <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Masuk</th>
                <th scope="col">Keluar</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($days as $day)
                <tr>
                    <th scope="row">{{ $day['date']->translatedFormat('l, d M Y') }}</th>
                    <td>{{ $day['in'] }}</td>
                    <td>{{ $day['out'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
