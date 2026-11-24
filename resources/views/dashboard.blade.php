@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $todayDate = now()->toDateString();
@endphp

<x-app-layout title="Dashboard">
    @if ($isAdmin)
        <x-slot:actions>
            <a
                href="{{ route('items.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs transition"
            >
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Barang Baru</span>
            </a>
        </x-slot:actions>
    @endif

    <div
        x-data="{
            orderModalOpen: false,
            orderingItem: {
                id: null,
                name: '',
                unit: '',
                ready_stock: 0,
                min_stock: 5,
                qty_ordered: 10,
                order_date: @js($todayDate),
                actionUrl: ''
            },
            openOrderModal(item) {
                const suggestedQty = item.suggested_qty ?? Math.max(1, (item.min_stock * 2) - item.ready_stock);
                this.orderingItem = {
                    ...item,
                    qty_ordered: suggestedQty,
                    order_date: @js($todayDate),
                    expected_date: @js(now()->addDays(3)->toDateString())
                };
                this.orderModalOpen = true;
            }
        }"
        class="space-y-5"
    >
        <!-- Top Row: Soft Pastel-Tinted KPI Cards ("Medication taken / Blood pressure / Mood level" Style) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 {{ $isAdmin ? 'xl:grid-cols-4' : 'lg:grid-cols-3' }}">
            <x-stat-card :href="route('items.index')" label="Barang Ready" :value="$stats['ready_count']" :caption="'dari ' . $stats['items_count'] . ' barang' . (($inventoryValuation ?? 0) > 0 ? ' · Aset ' . \App\Models\RestockOrder::formatRupiah($inventoryValuation) : '')" dot="bg-emerald-500" icon="box" />
            <x-stat-card :href="route('orders.out-of-stock')" label="Stok Habis" :value="$stats['out_of_stock_count']" caption="stok 0" dot="bg-rose-500" icon="warning" />
            @if ($isAdmin)
                <x-stat-card :href="route('orders.needs-order')" label="Harus Diorder" :value="$stats['needs_order_count']" caption="perlu restock" dot="bg-amber-500" icon="cart" />
            @endif
            <x-stat-card :href="route('orders.active')" label="Sedang Diorder" :value="$stats['active_orders_count']" :caption="'+' . $stats['active_orders_qty'] . ' unit · ' . \App\Models\RestockOrder::formatRupiah($stats['active_orders_value']) . ($stats['late_orders_count'] > 0 ? ' · ' . $stats['late_orders_count'] . ' terlambat' : '')" dot="bg-indigo-500" icon="truck" :class="$isAdmin ? '' : 'sm:col-span-2 lg:col-span-1'" />
        </div>

        <!-- Middle Bento Row: Left (8 cols) = Stock Flow Chart ("Heart rate"), Right (4 cols) = Akan Habis Minggu Ini ("Care team") -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-8">
                <x-stock-flow-chart :days="$stockFlow" />
            </div>

            <section class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Akan Habis Minggu Ini</h2>
                            <p class="text-xs text-slate-400 mt-0.5">Perkiraan dari rata-rata pemakaian {{ \App\Models\Item::USAGE_WINDOW_DAYS }} hari terakhir</p>
                        </div>
                        <a href="{{ route('items.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 shrink-0">Semua barang</a>
                    </div>

                    <ul class="mt-4 divide-y divide-slate-100">
                        @forelse ($runningOutItems as $runningOutItem)
                            @php
                                $daysEmpty = $runningOutItem->daysUntilEmpty();
                                $isUrgent = $daysEmpty !== null && $daysEmpty <= 2;
                            @endphp
                            <li x-show="matchesSearch(@js($runningOutItem->name))" class="py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="relative w-9 h-9 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-bold shrink-0">
                                        {{ mb_strtoupper(mb_substr($runningOutItem->name, 0, 2)) }}
                                        <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full ring-2 ring-white {{ $isUrgent ? 'bg-rose-500' : 'bg-amber-500' }}"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $runningOutItem->name }}</p>
                                        <p class="text-xs text-slate-500 truncate">
                                            Sisa {{ $runningOutItem->ready_stock }} {{ $runningOutItem->unit }} · pakai {{ $runningOutItem->usageLabel() }}
                                            @if ($runningOutItem->hasActiveOrder())
                                                · <span class="text-indigo-700 font-medium">+{{ $runningOutItem->activeOrderQty() }} sedang diorder</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold {{ $isUrgent ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/80' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/80' }}">
                                    {{ $runningOutItem->shortForecastLabel() }}
                                </span>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-slate-500">Tidak ada barang yang diperkirakan habis dalam 7 hari.</li>
                        @endforelse
                    </ul>
                </div>

                <a
                    href="{{ route('items.index') }}"
                    class="mt-4 w-full py-2.5 px-4 rounded-full border border-slate-200/90 hover:border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-800 flex items-center justify-center gap-1.5 transition"
                >
                    <x-icon name="box" class="w-3.5 h-3.5 text-slate-500" />
                    <span>Lihat Inventaris Lengkap</span>
                </a>
            </section>
        </div>

        @if ($expiringBatches->isNotEmpty())
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-bold text-slate-900">Mendekati Kedaluwarsa</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold ring-1 ring-amber-200/70">
                            {{ $expiringBatches->count() }} batch
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 hidden sm:block">Barang masuk yang kedaluwarsa dalam 7 hari atau sudah lewat</p>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($expiringBatches as $batch)
                        <li x-show="matchesSearch(@js($batch->item_name))" class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-full {{ $batch->daysUntilExpiry() <= 0 ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center shrink-0">
                                    <x-icon name="clock" class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900">{{ $batch->item_name }}</p>
                                    <p class="text-xs text-slate-500">
                                        Masuk {{ $batch->created_at->translatedFormat('d M') }} ({{ $batch->quantity }} {{ $batch->unit }}) · stok sekarang {{ $batch->item->ready_stock }} {{ $batch->item->unit }}
                                    </p>
                                </div>
                            </div>
                            <div class="shrink-0 flex items-center gap-3">
                                <span class="text-right text-xs font-semibold {{ $batch->daysUntilExpiry() <= 0 ? 'text-rose-700' : 'text-amber-700' }}">
                                    {{ $batch->expiryLabel() }}
                                    <span class="block font-normal text-slate-400">{{ $batch->expires_at->translatedFormat('d M Y') }}</span>
                                </span>
                                @if ($isAdmin)
                                    <form method="POST" action="{{ route('stock-movements.clear-expiry', $batch) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="px-2.5 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition cursor-pointer"
                                            title="Tandai batch ini sudah habis terpakai"
                                        >
                                            Sudah Habis
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <!-- Bottom Row: "Medication tracker" Style Lists for Perlu Diorder / Stok Habis & Sedang Diorder -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
            <!-- Left Tracker Card: Perlu Diorder (Admin) / Stok Habis (Management) -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-bold text-slate-900">{{ $isAdmin ? 'Perlu Diorder' : 'Stok Habis' }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                            +{{ $isAdmin ? $stats['needs_order_count'] : $stats['out_of_stock_count'] }}
                        </span>
                    </div>
                    <a href="{{ $isAdmin ? route('orders.needs-order') : route('orders.out-of-stock') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat semua</a>
                </div>

                <ul class="divide-y divide-slate-100">
                    @forelse ($priorityItems as $priorityItem)
                        @php
                            $stockPercent = $priorityItem->min_stock > 0
                                ? min(100, (int) round(($priorityItem->ready_stock / $priorityItem->min_stock) * 100))
                                : 0;
                            $ringStroke = $priorityItem->isOutOfStock() ? '#e11d48' : '#d97706';
                        @endphp
                        <li
                            x-show="matchesSearch(@js($priorityItem->name . ' ' . ($priorityItem->category?->name ?? '')))"
                            class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition"
                        >
                            <div class="flex items-center gap-3.5 min-w-0">
                                <!-- Circular Progress Ring ("Medication tracker" Progress Ring Style) -->
                                <div class="relative w-8 h-8 flex items-center justify-center shrink-0" aria-hidden="true">
                                    <svg class="w-8 h-8 -rotate-90" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="14" fill="none" stroke="#f1f5f9" stroke-width="3.5" />
                                        <circle
                                            cx="18"
                                            cy="18"
                                            r="14"
                                            fill="none"
                                            stroke="{{ $ringStroke }}"
                                            stroke-width="3.5"
                                            stroke-linecap="round"
                                            stroke-dasharray="88"
                                            stroke-dashoffset="{{ round(88 - (88 * max(8, $stockPercent) / 100), 1) }}"
                                        />
                                    </svg>
                                </div>

                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $priorityItem->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        Sisa <span class="font-semibold {{ $priorityItem->isOutOfStock() ? 'text-rose-700' : 'text-amber-700' }}">{{ $priorityItem->ready_stock }}</span>
                                        @if ($isAdmin)
                                            / min. {{ $priorityItem->min_stock }}
                                        @endif
                                        {{ $priorityItem->unit }}
                                    </p>
                                </div>
                            </div>

                            @if ($isAdmin)
                                <button
                                    type="button"
                                    @click="openOrderModal({
                                        id: {{ $priorityItem->id }},
                                        name: @js($priorityItem->name),
                                        unit: @js($priorityItem->unit),
                                        ready_stock: {{ $priorityItem->ready_stock }},
                                        min_stock: {{ $priorityItem->min_stock }},
                                        suggested_qty: {{ $priorityItem->recommendedOrderQty() }},
                                        unit_price: @js($priorityItem->default_unit_price),
                                        supplier: @js($priorityItem->supplier?->name),
                                        actionUrl: @js(route('items.restock-orders.store', $priorityItem))
                                    })"
                                    class="shrink-0 px-3.5 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold shadow-2xs transition cursor-pointer"
                                >
                                    Order
                                </button>
                            @else
                                <x-status-badge variant="out-of-stock">Stok Habis</x-status-badge>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">{{ $isAdmin ? 'Semua stok aman.' : 'Tidak ada barang yang kehabisan stok.' }}</li>
                    @endforelse
                </ul>
            </section>

            <!-- Right Tracker Card: Sedang Diorder -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-base font-bold text-slate-900">Sedang Diorder</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold">
                            {{ $stats['active_orders_count'] }} aktif
                        </span>
                    </div>
                    <a href="{{ route('orders.active') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat semua</a>
                </div>

                <ul class="divide-y divide-slate-100">
                    @forelse ($recentOrders as $recentOrder)
                        <li
                            x-show="matchesSearch(@js($recentOrder->item->name . ' ' . ($recentOrder->item->category?->name ?? '')))"
                            class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition"
                        >
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-8 h-8 rounded-full {{ $recentOrder->isLate() ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-indigo-600' }} flex items-center justify-center shrink-0">
                                    <x-icon name="truck" class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $recentOrder->item->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        Diorder {{ $recentOrder->order_date->translatedFormat('d M Y') }}
                                        @if ($recentOrder->isLate())
                                            · <span class="font-semibold text-rose-700">Terlambat {{ $recentOrder->daysLate() }} hari</span>
                                        @elseif ($recentOrder->expected_date)
                                            · datang {{ $recentOrder->expected_date->translatedFormat('d M') }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <div class="text-sm font-semibold text-indigo-700">+{{ $recentOrder->qty_ordered }} {{ $recentOrder->item->unit }}</div>
                                <x-rupiah :amount="$recentOrder->totalPrice()" class="text-xs text-slate-500" />
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">Tidak ada pesanan aktif.</li>
                    @endforelse
                </ul>

                @if ($stats['active_orders_count'] > 0)
                    <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3 text-sm">
                        <span class="text-slate-600 font-medium">Total nilai order aktif</span>
                        <x-rupiah :amount="$stats['active_orders_value']" class="font-bold text-slate-900" />
                    </div>
                @endif
            </section>
        </div>

        @if (isset($outletUsage) && $outletUsage->isNotEmpty())
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Pemakaian per Outlet (30 Hari Terakhir)</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Rekap distribusi pengeluaran stok berdasarkan tujuan outlet / departemen</p>
                    </div>
                    <a href="{{ route('stock-movements.index', ['type' => 'out', 'source' => 'manual']) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700 shrink-0">
                        Riwayat keluar
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($outletUsage as $outletRow)
                        <div class="px-4 py-3 rounded-xl border border-slate-200/80 bg-slate-50/50 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 truncate">{{ $outletRow['outlet'] }}</p>
                                <p class="text-xs text-slate-500">{{ $outletRow['count'] }}x pengambilan</p>
                            </div>
                            <span class="shrink-0 px-2.5 py-1 rounded-full bg-white border border-slate-200/80 text-xs font-bold text-slate-800">
                                {{ $outletRow['quantity'] }} unit
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <x-order-modal />
    </div>
</x-app-layout>
