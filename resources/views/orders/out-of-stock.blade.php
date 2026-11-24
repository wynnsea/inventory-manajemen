@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $todayDate = now()->toDateString();
@endphp

<x-app-layout title="Stok Habis">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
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
            },
            matchesItem(name, categoryId) {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                if (!matchesCat) return false;
                return this.matchesSearch(name);
            }
        }"
    >
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-xs font-semibold">
                    {{ $items->count() }} stok habis
                </span>
                <x-category-filter :categories="$categories" />
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50/60 text-xs font-medium text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status Order</th>
                            <th scope="col" class="px-4 py-3 font-medium">Diperbarui</th>
                            @if ($isAdmin)
                                <th scope="col" class="px-5 py-3 font-medium text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($items as $oItem)
                            @php
                                $catName = $oItem->category?->name ?? 'Tanpa Kategori';
                                $hasOrder = $oItem->hasActiveOrder();
                            @endphp
                            <tr
                                x-show="matchesItem(@js($oItem->name . ' ' . $catName), @js($oItem->category_id ?? ''))"
                                class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="font-medium text-slate-900">{{ $oItem->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $catName }} · min. {{ $oItem->min_stock }} {{ $oItem->unit }}</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    @if ($hasOrder)
                                        <x-status-badge variant="on-order">Sedang Diorder (+{{ $oItem->activeOrderQty() }} {{ $oItem->unit }})</x-status-badge>
                                    @else
                                        <x-status-badge variant="out-of-stock">Belum Diorder</x-status-badge>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-xs text-slate-500">
                                    {{ $oItem->updated_at?->diffForHumans() }}
                                </td>

                                @if ($isAdmin)
                                    <td class="block md:table-cell md:px-4 md:py-3 align-middle md:text-right whitespace-nowrap">
                                        @unless ($hasOrder)
                                            <button
                                                type="button"
                                                @click="openOrderModal({
                                                    id: {{ $oItem->id }},
                                                    name: @js($oItem->name),
                                                    unit: @js($oItem->unit),
                                                    ready_stock: {{ $oItem->ready_stock }},
                                                    min_stock: {{ $oItem->min_stock }},
                                                    suggested_qty: {{ $oItem->recommendedOrderQty() }},
                                                    unit_price: @js($oItem->default_unit_price),
                                                    supplier: @js($oItem->supplier?->name),
                                                    actionUrl: @js(route('items.restock-orders.store', $oItem))
                                                })"
                                                class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium transition cursor-pointer"
                                            >
                                                Buat Order
                                            </button>
                                        @endunless
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 4 : 3 }}" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada barang yang kehabisan stok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-order-modal />
    </div>
</x-app-layout>
