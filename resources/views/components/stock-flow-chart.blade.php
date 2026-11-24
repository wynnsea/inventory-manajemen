@props(['days'])

@php
    $peakValue = max(1, (int) $days->max(fn (array $day): int => max($day['in'], $day['out'])));
    $axisMax = max(4, (int) ceil($peakValue / 4) * 4);
    $totalIn = $days->sum('in');
    $totalOut = $days->sum('out');
    $lastIndex = $days->count() - 1;
@endphp

<section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 h-full flex flex-col justify-between" style="--series-in: #2a78d6; --series-out: #eb6834;">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <h2 class="text-base font-bold text-slate-900">Stok Masuk &amp; Keluar</h2>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-medium">
                7 hari terakhir
            </span>
        </div>

        <div class="flex items-center gap-4 text-xs text-slate-600" aria-hidden="true">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50/70">
                <span class="w-2 h-2 rounded-full" style="background: var(--series-in)"></span>
                Masuk <span class="text-sm font-bold text-slate-900">{{ $totalIn }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-orange-50/70">
                <span class="w-2 h-2 rounded-full" style="background: var(--series-out)"></span>
                Keluar <span class="text-sm font-bold text-slate-900">{{ $totalOut }}</span>
            </span>
            <svg class="hidden sm:block w-8 h-5 text-slate-300" viewBox="0 0 36 20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 10h7l3-7 4 14 3-9 2 2h15" />
            </svg>
        </div>
    </div>

    <div class="mt-6 flex gap-3" aria-hidden="true">
        <div class="relative h-44 w-7 shrink-0 text-right text-[11px] font-medium leading-none text-slate-400">
            <span class="absolute right-0 top-0 -translate-y-1/2">{{ $axisMax }}</span>
            <span class="absolute right-0 top-1/2 -translate-y-1/2">{{ $axisMax / 2 }}</span>
            <span class="absolute right-0 bottom-0 translate-y-1/2">0</span>
        </div>

        <div class="flex-1 min-w-0">
            <div class="relative h-44">
                <!-- Dashed Reference Grid Lines ("healthy" Chart Aesthetic) -->
                <div class="absolute inset-x-0 top-0 border-t border-dashed border-rose-200/80 flex items-center">
                    <span class="-mt-2.5 px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-semibold shadow-2xs">max</span>
                </div>
                <div class="absolute inset-x-0 top-1/2 border-t border-dashed border-slate-200/80"></div>
                <div class="absolute inset-x-0 bottom-0 border-t border-slate-200"></div>

                <div class="relative h-full flex gap-1.5 sm:gap-2.5 pt-3">
                    @foreach ($days as $index => $day)
                        @php
                            $dayTotal = $day['in'] + $day['out'];
                            $isToday = $day['date']->isToday();
                        @endphp
                        <div
                            x-data="{ hovered: false }"
                            @mouseenter="hovered = true"
                            @mouseleave="hovered = false"
                            class="relative flex-1 h-full flex flex-col items-center justify-end group"
                        >
                            @if ($dayTotal > 0)
                                <span
                                    @class([
                                        'mb-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold transition-transform group-hover:-translate-y-0.5',
                                        'bg-blue-600 text-white shadow-xs' => $isToday,
                                        'bg-slate-100 text-slate-700 ring-1 ring-slate-200/80' => ! $isToday,
                                    ])
                                >
                                    {{ $day['in'] > 0 ? '+' . $day['in'] : '' }}{{ $day['in'] > 0 && $day['out'] > 0 ? '/' : '' }}{{ $day['out'] > 0 ? '-' . $day['out'] : '' }}
                                </span>
                            @endif

                            <div
                                @class([
                                    'flex items-end justify-center gap-1 h-full w-full max-w-[54px] px-1.5 pt-2 rounded-2xl transition-colors',
                                    'bg-blue-50/60' => $isToday,
                                    'bg-slate-50/70 group-hover:bg-slate-100/80' => ! $isToday,
                                ])
                            >
                                @foreach (['in' => 'var(--series-in)', 'out' => 'var(--series-out)'] as $series => $color)
                                    <div
                                        class="flex-1 max-w-[20px] rounded-t-xl transition-all duration-200"
                                        style="background: {{ $color }}; height: {{ $day[$series] > 0 ? max(6, round($day[$series] / $axisMax * 100, 1)) . '%' : '3px' }}; opacity: {{ $day[$series] > 0 ? '1' : '0.2' }};"
                                    ></div>
                                @endforeach
                            </div>

                            <div
                                x-show="hovered"
                                x-cloak
                                @class([
                                    'pointer-events-none absolute bottom-full mb-1.5 z-10 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg',
                                    'left-0' => $index === 0,
                                    'right-0' => $index === $lastIndex,
                                    'left-1/2 -translate-x-1/2' => $index !== 0 && $index !== $lastIndex,
                                ])
                            >
                                <div class="font-semibold text-slate-900">{{ $day['date']->translatedFormat('l, d M') }}</div>
                                <div class="mt-1 flex items-center gap-1.5 text-slate-600">
                                    <span class="w-2 h-2 rounded-full" style="background: var(--series-in)"></span>
                                    Masuk <span class="font-semibold text-slate-900">{{ $day['in'] }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-slate-600">
                                    <span class="w-2 h-2 rounded-full" style="background: var(--series-out)"></span>
                                    Keluar <span class="font-semibold text-slate-900">{{ $day['out'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-2.5 flex gap-1.5 sm:gap-2.5">
                @foreach ($days as $day)
                    <div @class([
                        'flex-1 text-center text-xs',
                        'font-bold text-blue-600' => $day['date']->isToday(),
                        'font-medium text-slate-400' => ! $day['date']->isToday(),
                    ])>
                        {{ $day['date']->isToday() ? 'Hari ini' : $day['date']->translatedFormat('D j') }}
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
