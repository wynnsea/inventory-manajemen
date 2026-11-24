<x-app-layout title="Stok Keluar">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            takeStockModalOpen: false,
            takingReason: 'usage',
            takingItem: {
                name: '',
                unit: '',
                ready_stock: 0,
                quantity: 1,
                note: '',
                actionUrl: ''
            },
            openTakeStockModal(item) {
                this.takingItem = { ...item, quantity: 1, note: '' };
                this.takingReason = 'usage';
                this.takeStockModalOpen = true;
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
                                    <span class="font-medium text-slate-900">{{ $item->ready_stock }}</span>
                                    <span class="text-xs text-slate-500">{{ $item->unit }}</span>
                                    @if ($item->daysUntilEmpty() !== null)
                                        <div class="text-xs {{ $item->daysUntilEmpty() <= 7 ? 'text-amber-700' : 'text-slate-400' }}">{{ $item->forecastLabel() }}</div>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    @if ($item->isLowStock())
                                        <x-status-badge variant="needs-order">Hampir Habis</x-status-badge>
                                    @else
                                        <x-status-badge variant="ready">Ready Stock</x-status-badge>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle md:text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openTakeStockModal({
                                            name: @js($item->name),
                                            unit: @js($item->unit),
                                            ready_stock: {{ $item->ready_stock }},
                                            actionUrl: @js(route('items.stock-out.store', $item))
                                        })"
                                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium transition cursor-pointer"
                                    >
                                        Ambil Stok
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada barang yang bisa diambil.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div
            x-show="takeStockModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="takeStockModalOpen = false"
        >
            <div
                @click.outside="takeStockModalOpen = false"
                x-transition
                class="w-full sm:max-w-sm bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-slate-900">Ambil Stok</h2>
                        <p class="text-xs text-slate-500" x-text="takingItem.name"></p>
                    </div>
                    <button type="button" @click="takeStockModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" :action="takingItem.actionUrl" class="p-6 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="take_quantity" value="Jumlah Diambil" />
                        <div class="relative mt-1">
                            <x-text-input
                                id="take_quantity"
                                name="quantity"
                                type="number"
                                min="1"
                                class="block w-full pr-16"
                                x-model.number="takingItem.quantity"
                                x-bind:max="takingItem.ready_stock"
                                required
                            />
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400" x-text="takingItem.unit"></span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">
                            Stok sekarang <span class="font-medium text-slate-700" x-text="takingItem.ready_stock"></span>,
                            sisa setelah diambil <span class="font-medium text-slate-700" x-text="Math.max(0, takingItem.ready_stock - (Number(takingItem.quantity) || 0))"></span>
                        </p>
                    </div>

                    <div>
                        <x-input-label value="Jenis Pengeluaran Stok" />
                        <div class="mt-1.5 grid grid-cols-2 gap-2">
                            <label
                                class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-semibold cursor-pointer transition"
                                :class="takingReason === 'usage' ? 'border-blue-500 bg-blue-50/70 text-blue-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            >
                                <input type="radio" name="reason" value="usage" x-model="takingReason" class="sr-only">
                                <span>Pemakaian Outlet</span>
                            </label>
                            <label
                                class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-semibold cursor-pointer transition"
                                :class="takingReason === 'waste' ? 'border-rose-500 bg-rose-50/70 text-rose-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            >
                                <input type="radio" name="reason" value="waste" x-model="takingReason" class="sr-only">
                                <span>Rusak / Kedaluwarsa</span>
                            </label>
                        </div>
                        <p x-show="takingReason === 'waste'" class="mt-1 text-[11px] text-rose-600">
                            Stok rusak/kedaluwarsa tidak dihitung sebagai pemakaian harian agar saran order tetap akurat.
                        </p>
                    </div>

                    <div>
                        <x-input-label for="take_note" value="Tujuan Outlet / Keterangan (Opsional)" />
                        <div class="mt-1.5 flex flex-wrap gap-1.5" x-show="takingReason === 'usage'">
                            @foreach (\App\Models\StockMovement::OUTLET_PRESETS as $preset)
                                <button
                                    type="button"
                                    @click="takingItem.note = @js($preset)"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-medium border transition cursor-pointer"
                                    :class="takingItem.note === @js($preset) ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                >
                                    {{ $preset }}
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-1.5 flex flex-wrap gap-1.5" x-show="takingReason === 'waste'">
                            @foreach (\App\Models\StockMovement::WASTE_PRESETS as $wastePreset)
                                <button
                                    type="button"
                                    @click="takingItem.note = @js($wastePreset)"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-medium border transition cursor-pointer"
                                    :class="takingItem.note === @js($wastePreset) ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50/60 text-rose-700 border-rose-200 hover:bg-rose-100'"
                                >
                                    {{ $wastePreset }}
                                </button>
                            @endforeach
                        </div>
                        <x-text-input
                            id="take_note"
                            name="note"
                            type="text"
                            maxlength="100"
                            class="mt-2 block w-full"
                            placeholder="Contoh: dipakai Coffee Bar Lobby"
                            x-model="takingItem.note"
                        />
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <x-secondary-button @click="takeStockModalOpen = false">Batal</x-secondary-button>
                        <x-primary-button>Ambil Stok</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
