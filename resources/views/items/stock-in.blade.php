<x-app-layout title="Stok Masuk">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            stockInModalOpen: false,
            addingItem: {
                name: '',
                unit: '',
                ready_stock: 0,
                quantity: 1,
                note: '',
                actionUrl: ''
            },
            openStockInModal(item) {
                this.addingItem = { ...item, quantity: 1, note: '' };
                this.stockInModalOpen = true;
            },
            matchesItem(name, categoryId) {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                if (!matchesCat) return false;
                return this.matchesSearch(name);
            }
        }"
    >
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <x-category-filter :categories="$categories" />
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50 text-xs font-medium text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Stok</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
                            <th scope="col" class="px-4 py-2.5 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($items as $item)
                            @php
                                $categoryName = $item->category?->name ?? 'Tanpa Kategori';
                            @endphp
                            <tr
                                x-show="matchesItem(@js($item->name . ' ' . $categoryName), @js($item->category_id ?? ''))"
                                class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="font-medium text-slate-900">{{ $item->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $categoryName }} · min. {{ $item->min_stock }} {{ $item->unit }}</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <span class="font-medium {{ $item->isOutOfStock() ? 'text-rose-700' : 'text-slate-900' }}">{{ $item->ready_stock }}</span>
                                    <span class="text-xs text-slate-500">{{ $item->unit }}</span>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    @if ($item->isOutOfStock())
                                        <x-status-badge variant="out-of-stock">Stok Habis</x-status-badge>
                                    @elseif ($item->isLowStock())
                                        <x-status-badge variant="needs-order">Hampir Habis</x-status-badge>
                                    @else
                                        <x-status-badge variant="ready">Ready Stock</x-status-badge>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle md:text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openStockInModal({
                                            name: @js($item->name),
                                            unit: @js($item->unit),
                                            ready_stock: {{ $item->ready_stock }},
                                            actionUrl: @js(route('items.stock-in.store', $item))
                                        })"
                                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium transition cursor-pointer"
                                    >
                                        Tambah Stok
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada barang.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div
            x-show="stockInModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="stockInModalOpen = false"
        >
            <div
                @click.outside="stockInModalOpen = false"
                x-transition
                class="w-full sm:max-w-sm bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-slate-900">Tambah Stok</h2>
                        <p class="text-xs text-slate-500" x-text="addingItem.name"></p>
                    </div>
                    <button type="button" @click="stockInModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" :action="addingItem.actionUrl" class="p-6 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="stock_in_quantity" value="Jumlah Masuk" />
                        <div class="relative mt-1">
                            <x-text-input
                                id="stock_in_quantity"
                                name="quantity"
                                type="number"
                                min="1"
                                class="block w-full pr-16"
                                x-model.number="addingItem.quantity"
                                required
                            />
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400" x-text="addingItem.unit"></span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">
                            Stok sekarang <span class="font-medium text-slate-700" x-text="addingItem.ready_stock"></span>,
                            setelah ditambah <span class="font-medium text-slate-700" x-text="addingItem.ready_stock + (Number(addingItem.quantity) || 0)"></span>
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="stock_in_unit_price" value="Harga Beli (Rp, opsional)" />
                            <x-text-input id="stock_in_unit_price" name="unit_price" type="number" min="0" step="1" class="mt-1 block w-full" placeholder="Contoh: 285000" />
                        </div>
                        <div>
                            <x-input-label for="stock_in_expires_at" value="Kedaluwarsa (opsional)" />
                            <x-text-input id="stock_in_expires_at" name="expires_at" type="date" min="{{ today()->toDateString() }}" class="mt-1 block w-full" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="stock_in_note" value="Keterangan (Opsional)" />
                        <x-text-input
                            id="stock_in_note"
                            name="note"
                            type="text"
                            maxlength="100"
                            class="mt-1 block w-full"
                            placeholder="Contoh: retur dari outlet"
                            x-model="addingItem.note"
                        />
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <x-secondary-button @click="stockInModalOpen = false">Batal</x-secondary-button>
                        <x-primary-button>Tambah Stok</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
