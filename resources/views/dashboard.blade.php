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
            orderingItem: { id: null, name: '', unit: '', ready_stock: 0, min_stock: 5, qty_ordered: 10, unit_price: '', order_date: @js($todayDate), actionUrl: '' },
            openOrderModal(item) {
                this.orderingItem = { ...item, qty_ordered: item.suggested_qty, unit_price: '', order_date: @js($todayDate) };
                this.orderModalOpen = true;
            }
        }"
        class="space-y-5"
    >
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 {{ $isAdmin ? 'xl:grid-cols-4' : 'lg:grid-cols-3' }}">
            <x-stat-card :href="route('items.index')" label="Barang Ready" :value="$stats['ready_count']" :caption="'dari ' . $stats['items_count'] . ' barang'" dot="bg-emerald-500" icon="box" />
            <x-stat-card :href="route('orders.out-of-stock')" label="Stok Habis" :value="$stats['out_of_stock_count']" caption="stok 0" dot="bg-rose-500" icon="warning" />
            @if ($isAdmin)
                <x-stat-card :href="route('orders.needs-order')" label="Harus Diorder" :value="$stats['needs_order_count']" caption="perlu restock" dot="bg-amber-500" icon="cart" />
            @endif
            <x-stat-card :href="route('orders.active')" label="Sedang Diorder" :value="$stats['active_orders_count']" :caption="'+' . $stats['active_orders_qty'] . ' unit · ' . \App\Models\RestockOrder::formatRupiah($stats['active_orders_value'])" dot="bg-indigo-500" icon="truck" :class="$isAdmin ? '' : 'sm:col-span-2 lg:col-span-1'" />
        </div>

        <x-stock-flow-chart :days="$stockFlow" />

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">{{ $isAdmin ? 'Perlu Diorder' : 'Stok Habis' }}</h2>
                    <a href="{{ $isAdmin ? route('orders.needs-order') : route('orders.out-of-stock') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat semua</a>
                </div>

                <ul class="divide-y divide-slate-100">
                    @forelse ($priorityItems as $priorityItem)
                        <li
                            x-show="matchesSearch(@js($priorityItem->name . ' ' . ($priorityItem->category?->name ?? '')))"
                            class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition"
                        >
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

                            @if ($isAdmin)
                                <button
                                    type="button"
                                    @click="openOrderModal({
                                        id: {{ $priorityItem->id }},
                                        name: @js($priorityItem->name),
                                        unit: @js($priorityItem->unit),
                                        ready_stock: {{ $priorityItem->ready_stock }},
                                        min_stock: {{ $priorityItem->min_stock }},
                                        suggested_qty: {{ $priorityItem->suggestedOrderQty() }},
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

            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">Sedang Diorder</h2>
                    <a href="{{ route('orders.active') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat semua</a>
                </div>

                <ul class="divide-y divide-slate-100">
                    @forelse ($recentOrders as $recentOrder)
                        <li
                            x-show="matchesSearch(@js($recentOrder->item->name))"
                            class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 truncate">{{ $recentOrder->item->name }}</p>
                                <p class="text-xs text-slate-500">Diorder {{ $recentOrder->order_date->translatedFormat('d M Y') }}</p>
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

        <x-order-modal />
    </div>
</x-app-layout>
