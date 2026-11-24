@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $todayDate = now()->toDateString();

    $supplierGroups = $items->groupBy(fn (\App\Models\Item $item): string => $item->supplier?->name ?? 'Tanpa Supplier');
@endphp

<x-app-layout title="Harus Diorder">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            orderModalOpen: false,
            poModalOpen: false,
            copiedPo: false,
            poDraft: {
                supplier: '',
                phone: '',
                whatsappUrl: '',
                text: '',
                itemIds: []
            },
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
            openPoModal(draft) {
                this.poDraft = draft;
                this.copiedPo = false;
                this.poModalOpen = true;
            },
            copyPoText() {
                navigator.clipboard?.writeText(this.poDraft.text);
                this.copiedPo = true;
            },
            matchesItem(name, categoryId) {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                if (!matchesCat) return false;
                return this.matchesSearch(name);
            }
        }"
        class="space-y-5"
    >
        @if ($isAdmin && $items->isNotEmpty())
            <!-- Supplier Batch PO & WhatsApp Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                @foreach ($supplierGroups as $supplierName => $groupItems)
                    @php
                        $firstSupplier = $groupItems->first()?->supplier;
                        $cleanPhone = $firstSupplier?->phone ? preg_replace('/[^0-9]/', '', $firstSupplier->phone) : '';
                        if (str_starts_with($cleanPhone, '0')) {
                            $cleanPhone = '62'.substr($cleanPhone, 1);
                        }
                        $lines = ["Halo {$supplierName},", 'Berikut pesanan restock '.config('app.name', 'Inventory Monitor').' ('.today()->translatedFormat('d M Y').'):', ''];
                        $groupTotal = 0;
                        foreach ($groupItems as $gItem) {
                            $recQty = $gItem->recommendedOrderQty();
                            $price = (int) ($gItem->default_unit_price ?? 0);
                            $sub = $recQty * $price;
                            $groupTotal += $sub;
                            $priceLabel = $price > 0 ? ' @ '.\App\Models\RestockOrder::formatRupiah($price) : '';
                            $lines[] = "- {$gItem->name}: {$recQty} {$gItem->unit}{$priceLabel}";
                        }
                        if ($groupTotal > 0) {
                            $lines[] = '';
                            $lines[] = 'Estimasi Total: '.\App\Models\RestockOrder::formatRupiah($groupTotal);
                        }
                        $lines[] = 'Terima kasih.';
                        $poText = implode("\n", $lines);
                        $waUrl = $cleanPhone !== '' ? 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($poText) : '';
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 truncate">{{ $supplierName }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-[11px] font-semibold shrink-0">
                                    {{ $groupItems->count() }} barang
                                </span>
                            </div>
                            @if ($firstSupplier?->contact_person || $firstSupplier?->phone)
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ collect([$firstSupplier->contact_person, $firstSupplier->phone])->filter()->implode(' · ') }}
                                </p>
                            @endif
                            <p class="mt-2 text-xs text-slate-600">
                                Estimasi PO: <span class="font-bold text-slate-900">{{ \App\Models\RestockOrder::formatRupiah($groupTotal) }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                            <button
                                type="button"
                                @click="openPoModal({
                                    supplier: @js($supplierName),
                                    phone: @js($firstSupplier?->phone ?? ''),
                                    whatsappUrl: @js($waUrl),
                                    text: @js($poText),
                                    itemIds: @js($groupItems->pluck('id')->values())
                                })"
                                class="px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer"
                            >
                                Format PO / WA
                            </button>

                            <form method="POST" action="{{ route('orders.batch.store') }}" class="inline">
                                @csrf
                                @foreach ($groupItems as $gItem)
                                    <input type="hidden" name="item_ids[]" value="{{ $gItem->id }}">
                                @endforeach
                                <button
                                    type="submit"
                                    class="px-3 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                                >
                                    Order Semua ({{ $groupItems->count() }})
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold">
                    {{ $items->count() }} perlu diorder
                </span>
                <x-category-filter :categories="$categories" />
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50/60 text-xs font-medium text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-3 font-medium">Stok</th>
                            <th scope="col" class="px-4 py-3 font-medium">Alasan</th>
                            @if ($isAdmin)
                                <th scope="col" class="px-5 py-3 font-medium text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($items as $nItem)
                            @php
                                $catName = $nItem->category?->name ?? 'Tanpa Kategori';
                            @endphp
                            <tr
                                x-show="matchesItem(@js($nItem->name . ' ' . $catName . ' ' . ($nItem->supplier?->name ?? '')), @js($nItem->category_id ?? ''))"
                                class="block md:table-row p-4 md:p-0 hover:bg-slate-50/60 transition space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle">
                                    <a href="{{ route('items.show', $nItem) }}" class="font-semibold text-slate-900 hover:text-blue-600 transition">
                                        {{ $nItem->name }}
                                    </a>
                                    <div class="text-xs text-slate-500">
                                        {{ $catName }}{{ $nItem->supplier ? ' · ' . $nItem->supplier->name : '' }}
                                    </div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <span class="font-semibold {{ $nItem->isOutOfStock() ? 'text-rose-700' : 'text-amber-700' }}">{{ $nItem->ready_stock }}</span>
                                    <span class="text-xs text-slate-500">/ min. {{ $nItem->min_stock }} {{ $nItem->unit }}</span>
                                    <div class="text-xs text-slate-400">Saran order {{ $nItem->recommendedOrderQty() }} {{ $nItem->unit }}@if ($nItem->daysUntilEmpty() !== null) · {{ $nItem->usageLabel() }}@endif</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    @if ($nItem->isOutOfStock())
                                        <x-status-badge variant="out-of-stock">Stok Habis</x-status-badge>
                                    @elseif ($nItem->isLowStock())
                                        <x-status-badge variant="needs-order">Di Bawah Minimum</x-status-badge>
                                    @else
                                        <x-status-badge variant="needs-order">Ditandai Manual</x-status-badge>
                                    @endif
                                </td>

                                @if ($isAdmin)
                                    <td class="block md:table-cell md:px-5 md:py-3.5 align-middle md:text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="openOrderModal({
                                                id: {{ $nItem->id }},
                                                name: @js($nItem->name),
                                                unit: @js($nItem->unit),
                                                ready_stock: {{ $nItem->ready_stock }},
                                                min_stock: {{ $nItem->min_stock }},
                                                suggested_qty: {{ $nItem->recommendedOrderQty() }},
                                                unit_price: @js($nItem->default_unit_price),
                                                supplier: @js($nItem->supplier?->name),
                                                actionUrl: @js(route('items.restock-orders.store', $nItem))
                                            })"
                                            class="px-3.5 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer"
                                        >
                                            Buat Order
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 4 : 3 }}" class="px-5 py-10 text-center text-sm text-slate-500">
                                    Tidak ada barang yang perlu diorder.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($isAdmin)
            <!-- Modal Format Pesanan WhatsApp / PO Supplier -->
            <div
                x-show="poModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
                @keydown.escape.window="poModalOpen = false"
            >
                <div
                    @click.outside="poModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl border border-slate-200 shadow-xl overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Format Pesanan (PO) Supplier</h2>
                            <p class="text-xs text-slate-500" x-text="poDraft.supplier"></p>
                        </div>
                        <button type="button" @click="poModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <textarea
                            rows="8"
                            readonly
                            x-model="poDraft.text"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs font-mono text-slate-800 focus:outline-none"
                        ></textarea>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <button
                                type="button"
                                @click="copyPoText()"
                                class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer"
                            >
                                <span x-text="copiedPo ? '✓ Tersalin ke Clipboard' : 'Salin Teks PO'"></span>
                            </button>

                            <template x-if="poDraft.whatsappUrl">
                                <a
                                    :href="poDraft.whatsappUrl"
                                    target="_blank"
                                    rel="noopener"
                                    class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold transition"
                                >
                                    Kirim via WhatsApp &rarr;
                                </a>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <x-order-modal />
    </div>
</x-app-layout>
