@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $todayDate = now()->toDateString();
    $firstName = \Illuminate\Support\Str::of($user->name)->explode(' ')->first();
    $priorityCount = $isAdmin ? $stats['needs_order_count'] : $stats['out_of_stock_count'];
@endphp

<x-app-layout title="Dashboard" :heading="'Halo, ' . $firstName . '! 👋'" subheading="Ini ringkasan stok hotel hari ini.">
    @if ($isAdmin)
        <x-slot:actions>
            <a
                href="{{ route('items.index') }}"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition"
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
        <!-- KPI cards + stock flow chart -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <div class="grid grid-cols-2 gap-3 sm:gap-5">
                <x-stat-card :href="route('items.index')" label="Barang Ready" :value="$stats['ready_count']" :caption="'dari ' . $stats['items_count'] . ' barang'" dot="bg-emerald-500" highlight />
                <x-stat-card :href="route('orders.out-of-stock')" label="Stok Habis" :value="$stats['out_of_stock_count']" caption="stok 0, segera isi" dot="bg-rose-500" />
                @if ($isAdmin)
                    <x-stat-card :href="route('orders.needs-order')" label="Harus Diorder" :value="$stats['needs_order_count']" caption="perlu restock" dot="bg-amber-500" />
                @endif
                <x-stat-card :href="route('orders.active')" label="Sedang Diorder" :value="$stats['active_orders_count']" :caption="'+' . $stats['active_orders_qty'] . ' unit · ' . \App\Models\RestockOrder::formatRupiah($stats['active_orders_value'])" dot="bg-indigo-500" />
                @unless ($isAdmin)
                    <x-stat-card :href="route('items.index')" label="Total Barang" :value="$stats['items_count']" caption="semua barang terdaftar" dot="bg-slate-400" />
                @endunless
            </div>

            <x-stock-flow-chart :days="$stockFlow" />
        </div>

        <!-- Big number cards + stock condition donut -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-5">
            <a href="{{ route('orders.active') }}" class="group xl:col-span-3 flex flex-col justify-between gap-8 p-5 sm:p-6 rounded-3xl bg-white shadow-card hover:-translate-y-0.5 transition">
                <div class="flex items-start justify-between">
                    <span class="w-11 h-11 rounded-full bg-canvas text-ink flex items-center justify-center">
                        <x-icon name="truck" class="w-5 h-5" />
                    </span>
                    <span class="w-10 h-10 rounded-full bg-brand-600 text-white flex items-center justify-center group-hover:bg-brand-700 transition">
                        <x-icon name="arrow-up-right" class="w-4 h-4" />
                    </span>
                </div>
                <div>
                    <p class="text-ink"><span class="text-5xl font-bold tracking-tight">{{ $stats['active_orders_count'] }}</span> <span class="text-2xl font-semibold">order</span></p>
                    <p class="mt-2 text-sm text-slate-500">
                        <span class="font-semibold text-brand-600">{{ $stats['active_orders_qty'] }} unit</span> menunggu konfirmasi barang datang.
                    </p>
                </div>
            </a>

            <a href="{{ $isAdmin ? route('orders.needs-order') : route('orders.out-of-stock') }}" class="group xl:col-span-3 flex flex-col justify-between gap-8 p-5 sm:p-6 rounded-3xl bg-white shadow-card hover:-translate-y-0.5 transition">
                <div class="flex items-start justify-between">
                    <span class="w-11 h-11 rounded-full bg-canvas text-ink flex items-center justify-center">
                        <x-icon :name="$isAdmin ? 'cart' : 'warning'" class="w-5 h-5" />
                    </span>
                    <span class="w-10 h-10 rounded-full bg-brand-600 text-white flex items-center justify-center group-hover:bg-brand-700 transition">
                        <x-icon name="arrow-up-right" class="w-4 h-4" />
                    </span>
                </div>
                <div>
                    <p class="text-ink"><span class="text-5xl font-bold tracking-tight">{{ $priorityCount }}</span> <span class="text-2xl font-semibold">barang</span></p>
                    <p class="mt-2 text-sm text-slate-500">
                        @if ($isAdmin)
                            <span class="font-semibold text-amber-600">perlu diorder</span> sebelum stok habis.
                        @else
                            <span class="font-semibold text-rose-600">stok habis</span>, menunggu diorder.
                        @endif
                    </p>
                </div>
            </a>

            <x-stock-health-donut :health="$stockHealth" class="sm:col-span-2 xl:col-span-6" />
        </div>

        <!-- Lists -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 items-start">
            <section class="bg-white rounded-3xl shadow-card overflow-hidden">
                <div class="px-5 sm:px-6 pt-5 pb-4 flex items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-ink">{{ $isAdmin ? 'Perlu Diorder' : 'Stok Habis' }}</h2>
                    <a href="{{ $isAdmin ? route('orders.needs-order') : route('orders.out-of-stock') }}" class="inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700">
                        Lihat semua <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                </div>

                <ul class="px-3 pb-3 space-y-1">
                    @forelse ($priorityItems as $priorityItem)
                        @php
                            $stockPercent = $priorityItem->min_stock > 0 ? min(100, round($priorityItem->ready_stock / $priorityItem->min_stock * 100)) : 0;
                        @endphp
                        <li
                            x-show="matchesSearch(@js($priorityItem->name . ' ' . ($priorityItem->category?->name ?? '')))"
                            class="px-3 py-3 rounded-2xl flex items-center gap-3.5 hover:bg-canvas/70 transition"
                        >
                            <span @class([
                                'w-11 h-11 rounded-2xl flex items-center justify-center shrink-0',
                                'bg-rose-50 text-rose-600' => $priorityItem->isOutOfStock(),
                                'bg-amber-50 text-amber-600' => ! $priorityItem->isOutOfStock(),
                            ])>
                                <x-icon :name="$priorityItem->isOutOfStock() ? 'warning' : 'box'" class="w-5 h-5" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 sm:gap-2">
                                    <p class="text-sm font-semibold text-ink truncate">{{ $priorityItem->name }}</p>
                                    <p class="text-xs text-slate-500 shrink-0">
                                        Sisa <span class="font-bold {{ $priorityItem->isOutOfStock() ? 'text-rose-600' : 'text-amber-600' }}">{{ $priorityItem->ready_stock }}</span>
                                        @if ($isAdmin)
                                            / min. {{ $priorityItem->min_stock }}
                                        @endif
                                        {{ $priorityItem->unit }}
                                    </p>
                                </div>
                                <div class="mt-2 h-1.5 rounded-full bg-canvas overflow-hidden">
                                    <div class="h-full rounded-full {{ $priorityItem->isOutOfStock() ? 'bg-rose-400' : 'bg-amber-400' }}" style="width: {{ max(3, $stockPercent) }}%"></div>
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
                                        suggested_qty: {{ $priorityItem->suggestedOrderQty() }},
                                        actionUrl: @js(route('items.restock-orders.store', $priorityItem))
                                    })"
                                    class="shrink-0 px-4 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition cursor-pointer"
                                >
                                    Order
                                </button>
                            @else
                                <x-status-badge variant="out-of-stock" class="shrink-0">Stok Habis</x-status-badge>
                            @endif
                        </li>
                    @empty
                        <li class="px-3 py-10 text-center text-sm text-slate-500">{{ $isAdmin ? 'Semua stok aman.' : 'Tidak ada barang yang kehabisan stok.' }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="bg-white rounded-3xl shadow-card overflow-hidden">
                <div class="px-5 sm:px-6 pt-5 pb-4 flex items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-ink">Sedang Diorder</h2>
                    <a href="{{ route('orders.active') }}" class="inline-flex items-center gap-1 text-xs font-bold text-brand-600 hover:text-brand-700">
                        Lihat semua <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                </div>

                <ul class="px-3 pb-3 space-y-1">
                    @forelse ($recentOrders as $recentOrder)
                        <li
                            x-show="matchesSearch(@js($recentOrder->item->name))"
                            class="px-3 py-3 rounded-2xl flex items-center gap-3.5 hover:bg-canvas/70 transition"
                        >
                            <span class="w-11 h-11 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                                <x-icon name="truck" class="w-5 h-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-ink truncate">{{ $recentOrder->item->name }}</p>
                                <p class="text-xs text-slate-400">Diorder {{ $recentOrder->order_date->translatedFormat('d M Y') }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <div class="text-sm font-bold text-brand-600">+{{ $recentOrder->qty_ordered }} {{ $recentOrder->item->unit }}</div>
                                <x-rupiah :amount="$recentOrder->totalPrice()" class="text-xs text-slate-500" />
                            </div>
                        </li>
                    @empty
                        <li class="px-3 py-10 text-center text-sm text-slate-500">Tidak ada pesanan aktif.</li>
                    @endforelse
                </ul>

                @if ($stats['active_orders_count'] > 0)
                    <div class="mx-3 mb-3 px-4 py-3.5 rounded-2xl bg-brand-600 text-white flex items-center justify-between gap-3 text-sm">
                        <span class="text-white/70 font-medium">Total nilai order aktif</span>
                        <x-rupiah :amount="$stats['active_orders_value']" class="font-bold" />
                    </div>
                @endif
            </section>
        </div>

        <x-order-modal />
    </div>
</x-app-layout>
