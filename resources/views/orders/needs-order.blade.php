@php
    $todayDate = now()->toDateString();
@endphp

<x-app-layout title="Harus Diorder">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            orderModalOpen: false,
            orderingItem: { id: null, name: '', unit: '', ready_stock: 0, min_stock: 5, qty_ordered: 10, unit_price: '', order_date: @js($todayDate), actionUrl: '' },
            openOrderModal(item) {
                this.orderingItem = { ...item, qty_ordered: item.suggested_qty, unit_price: '', order_date: @js($todayDate) };
                this.orderModalOpen = true;
            },
            matchesItem(name, categoryId) {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                return matchesCat && this.matchesSearch(name);
            }
        }"
    >
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold">{{ $items->count() }} perlu diorder</span>
                <x-category-filter :categories="$categories" />
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50/60 text-xs font-medium text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-3 font-medium">Stok</th>
                            <th scope="col" class="px-4 py-3 font-medium">Alasan</th>
                            <th scope="col" class="px-5 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($items as $item)
                            @php
                                $categoryName = $item->category?->name ?? 'Tanpa Kategori';
                            @endphp
                            <tr
                                x-show="matchesItem(@js($item->name . ' ' . $categoryName), @js($item->category_id ?? ''))"
                                class="block md:table-row p-4 md:p-0 hover:bg-slate-50/60 transition space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle">
                                    <div class="font-semibold text-slate-900">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $categoryName }}</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <span class="font-semibold {{ $item->isOutOfStock() ? 'text-rose-700' : 'text-amber-700' }}">{{ $item->ready_stock }}</span>
                                    <span class="text-xs text-slate-500">/ min. {{ $item->min_stock }} {{ $item->unit }}</span>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    @if ($item->isOutOfStock())
                                        <x-status-badge variant="out-of-stock">Stok Habis</x-status-badge>
                                    @elseif ($item->isLowStock())
                                        <x-status-badge variant="needs-order">Di Bawah Minimum</x-status-badge>
                                    @else
                                        <x-status-badge variant="needs-order">Ditandai Manual</x-status-badge>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle md:text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openOrderModal({
                                            id: {{ $item->id }},
                                            name: @js($item->name),
                                            unit: @js($item->unit),
                                            ready_stock: {{ $item->ready_stock }},
                                            min_stock: {{ $item->min_stock }},
                                            suggested_qty: {{ $item->suggestedOrderQty() }},
                                            actionUrl: @js(route('items.restock-orders.store', $item))
                                        })"
                                        class="px-3.5 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                                    >
                                        Buat Order
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada barang yang perlu diorder.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-order-modal />
    </div>
</x-app-layout>
