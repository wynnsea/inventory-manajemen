@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $todayDate = now()->toDateString();
@endphp

<x-app-layout :title="'Kartu Stok: ' . $item->name">
    <x-slot:actions>
        <button
            type="button"
            onclick="window.print()"
            class="print:hidden inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer"
        >
            <x-icon name="clipboard" class="w-3.5 h-3.5" />
            <span>Cetak Kartu Stok</span>
        </button>
        <a
            href="{{ route('items.index') }}"
            class="print:hidden inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition"
        >
            &larr; Kembali ke Data Barang
        </a>
    </x-slot:actions>

    <div
        x-data="{
            orderModalOpen: false,
            orderingItem: {
                id: {{ $item->id }},
                name: @js($item->name),
                unit: @js($item->unit),
                ready_stock: {{ $item->ready_stock }},
                min_stock: {{ $item->min_stock }},
                qty_ordered: {{ $item->recommendedOrderQty() }},
                unit_price: @js($item->default_unit_price),
                supplier: @js($item->supplier?->name),
                order_date: @js($todayDate),
                expected_date: @js(now()->addDays(3)->toDateString()),
                actionUrl: @js(route('items.restock-orders.store', $item))
            }
        }"
        class="space-y-5"
    >
        <!-- Top Item Summary Cards ("healthy" Pastel KPI Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
            <!-- Ready Stock Card -->
            <div class="bg-gradient-to-r from-emerald-50/90 via-teal-50/40 to-white p-4 sm:px-5 rounded-2xl border border-emerald-100/90 shadow-2xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-full bg-white shadow-xs ring-1 ring-slate-900/5 flex items-center justify-center text-emerald-600 shrink-0">
                    <x-icon name="box" class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-slate-500">Ready Stock Saat Ini</div>
                    <div class="mt-0.5 flex items-baseline gap-1.5">
                        <span class="text-2xl font-bold text-slate-900">{{ $item->ready_stock }}</span>
                        <span class="text-xs text-slate-500">{{ $item->unit }} (min. {{ $item->min_stock }})</span>
                    </div>
                </div>
            </div>

            <!-- Usage & Forecast Card -->
            <div class="bg-gradient-to-r from-amber-50/90 via-orange-50/40 to-white p-4 sm:px-5 rounded-2xl border border-amber-100/90 shadow-2xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-full bg-white shadow-xs ring-1 ring-slate-900/5 flex items-center justify-center text-amber-600 shrink-0">
                    <x-icon name="chart" class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-slate-500">Pemakaian &amp; Estimasi Habis</div>
                    <div class="mt-0.5 text-lg font-bold text-slate-900 truncate">{{ $item->forecastLabel() }}</div>
                    <div class="text-xs text-slate-500">Rata-rata {{ $item->usageLabel() }} · saran order {{ $item->recommendedOrderQty() }} {{ $item->unit }}</div>
                </div>
            </div>

            <!-- Supplier & Purchase Price Card -->
            <div class="bg-gradient-to-r from-indigo-50/90 via-blue-50/40 to-white p-4 sm:px-5 rounded-2xl border border-indigo-100/90 shadow-2xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-full bg-white shadow-xs ring-1 ring-slate-900/5 flex items-center justify-center text-indigo-600 shrink-0">
                    <x-icon name="building" class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-slate-500">Harga Beli &amp; Supplier</div>
                    <div class="mt-0.5 text-lg font-bold text-slate-900">
                        <x-rupiah :amount="$item->default_unit_price" />
                        <span class="text-xs font-normal text-slate-500">/ {{ $item->unit }}</span>
                    </div>
                    <div class="text-xs text-slate-500 truncate">{{ $item->supplier?->name ?? 'Tanpa Supplier' }}</div>
                </div>
            </div>

            <!-- Metadata & Status Action Card -->
            <div class="bg-white p-4 sm:px-5 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-mono text-slate-500">{{ $item->sku ?? 'TANPA-SKU' }}</span>
                    @if ($item->isArchived())
                        <x-status-badge variant="cancelled">Nonaktif</x-status-badge>
                    @elseif ($item->hasActiveOrder())
                        <x-status-badge variant="on-order">Sedang Diorder (+{{ $item->activeOrderQty() }})</x-status-badge>
                    @elseif ($item->isOutOfStock())
                        <x-status-badge variant="out-of-stock">Stok Habis</x-status-badge>
                    @elseif ($isAdmin && $item->needsOrder())
                        <x-status-badge variant="needs-order">Harus Diorder</x-status-badge>
                    @else
                        <x-status-badge variant="ready">Ready Stock</x-status-badge>
                    @endif
                </div>
                <div class="text-xs text-slate-500 truncate">
                    {{ $item->category?->name ?? 'Tanpa Kategori' }}{{ $item->storage_location ? ' · ' . $item->storage_location : '' }}
                </div>
                @if ($isAdmin && ! $item->isArchived() && ! $item->hasActiveOrder())
                    <button
                        type="button"
                        @click="orderModalOpen = true"
                        class="w-full py-1.5 px-3 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                    >
                        + Buat Order Restock
                    </button>
                @endif
            </div>
        </div>

        <!-- Expiring Batches for this Item -->
        @if ($expiringBatches->isNotEmpty())
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">Batch Kedaluwarsa Aktif ({{ $expiringBatches->count() }})</h2>
                    <span class="text-xs text-slate-400">Batch stok masuk yang memiliki tanggal kedaluwarsa</span>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($expiringBatches as $batch)
                        <li class="px-5 py-3.5 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-semibold text-slate-900">
                                    Batch masuk {{ $batch->created_at?->translatedFormat('d M Y') }} (+{{ $batch->quantity }} {{ $batch->unit }})
                                </div>
                                <div class="text-xs text-slate-500">
                                    Kedaluwarsa: <span class="font-semibold {{ $batch->daysUntilExpiry() <= 7 ? 'text-rose-700' : 'text-slate-700' }}">{{ $batch->expires_at->translatedFormat('d M Y') }} ({{ $batch->expiryLabel() }})</span>
                                </div>
                            </div>
                            @if ($isAdmin)
                                <form method="POST" action="{{ route('stock-movements.clear-expiry', $batch) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer"
                                    >
                                        Tandai Habis Terpakai
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <!-- Two-Column Ledger: Left = Riwayat Pergerakan Stok, Right = Riwayat Order & Harga Beli -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Left (7 cols): Riwayat Pergerakan Stok Barang Ini -->
            <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Riwayat Keluar-Masuk Stok</h2>
                    <span class="text-xs text-slate-400">{{ $movements->count() }} transaksi terakhir</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                        <thead class="bg-slate-50/60 text-xs font-medium text-slate-400">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-medium">Waktu</th>
                                <th scope="col" class="px-4 py-3 font-medium">Perubahan</th>
                                <th scope="col" class="px-4 py-3 font-medium">Stok</th>
                                <th scope="col" class="px-5 py-3 font-medium">Oleh &amp; Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($movements as $movement)
                                <tr @class(['hover:bg-slate-50/60 transition', 'opacity-50 line-through' => $movement->isVoided()])>
                                    <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-600">
                                        <div class="font-medium text-slate-900">{{ $movement->created_at?->translatedFormat('d M Y, H:i') }}</div>
                                        <div class="text-slate-400">{{ $movement->created_at?->diffForHumans() }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-semibold {{ $movement->isIn() ? 'text-emerald-700' : 'text-rose-700' }}">
                                            {{ $movement->isIn() ? '+' : '-' }}{{ $movement->quantity }} {{ $movement->unit }}
                                        </div>
                                        <div class="text-xs text-slate-500">{{ $movement->sourceLabel() }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                        {{ $movement->stock_before }} &rarr; {{ $movement->stock_after }}
                                    </td>
                                    <td class="px-5 py-3 text-xs text-slate-600">
                                        <div class="font-medium text-slate-800">{{ $movement->user_name }}</div>
                                        <div class="text-slate-500">{{ $movement->note ?? '-' }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada riwayat pergerakan stok untuk barang ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Right (5 cols): Riwayat Order & Perubahan Harga Beli -->
            <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Riwayat Order &amp; Harga</h2>
                    <span class="text-xs text-slate-400">{{ $orders->count() }} order terakhir</span>
                </div>

                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($orders as $order)
                        <li class="px-5 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-900">+{{ $order->qty_ordered }} {{ $item->unit }}</span>
                                    @if ($order->status === \App\Models\RestockOrder::STATUS_RECEIVED)
                                        <x-status-badge variant="ready">Diterima</x-status-badge>
                                    @elseif ($order->status === \App\Models\RestockOrder::STATUS_CANCELLED)
                                        <x-status-badge variant="cancelled">Dibatalkan</x-status-badge>
                                    @else
                                        <x-status-badge variant="on-order">Sedang Diorder</x-status-badge>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $order->order_date->translatedFormat('d M Y') }}{{ $order->supplier_name ? ' · ' . $order->supplier_name : '' }}
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <x-rupiah :amount="$order->totalPrice()" class="font-semibold text-slate-900 block" />
                                @if ($order->unit_price !== null)
                                    <span class="text-xs text-slate-400">@ <x-rupiah :amount="$order->unit_price" /></span>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada riwayat order untuk barang ini.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <x-order-modal />
    </div>
</x-app-layout>
