@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
@endphp

@if ($user?->isAdmin())
    <div
        x-show="orderModalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
        @keydown.escape.window="orderModalOpen = false"
    >
        <div
            @click.outside="orderModalOpen = false"
            x-transition
            class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl overflow-hidden"
        >
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Buat Order Restock Barang</h2>
                    <p class="text-xs text-slate-500">Dicatat oleh: <strong class="text-slate-700">{{ $user->name }}</strong></p>
                </div>
                <button type="button" @click="orderModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <form method="POST" :action="orderingItem.actionUrl" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="item_id" :value="orderingItem.id">

                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <div>
                        <div class="text-xs text-slate-500">Nama Barang</div>
                        <div class="text-sm font-semibold text-slate-900" x-text="orderingItem.name"></div>
                        <div class="text-xs text-slate-500" x-show="orderingItem.supplier" x-text="'Supplier: ' + orderingItem.supplier"></div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-slate-500">Sisa Stok Saat Ini</div>
                        <div class="text-sm font-semibold text-slate-900">
                            <span x-text="orderingItem.ready_stock"></span>
                            <span x-text="orderingItem.unit"></span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="order_qty" value="Jumlah Diorder" />
                        <div class="relative mt-1">
                            <x-text-input
                                id="order_qty"
                                name="qty_ordered"
                                type="number"
                                min="1"
                                class="block w-full pr-12"
                                x-model="orderingItem.qty_ordered"
                                required
                            />
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400 font-medium" x-text="orderingItem.unit"></span>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="order_unit_price" value="Harga Satuan (Rp)" />
                        <x-text-input
                            id="order_unit_price"
                            name="unit_price"
                            type="number"
                            min="0"
                            step="1"
                            class="mt-1 block w-full"
                            placeholder="Contoh: 285000"
                            x-model="orderingItem.unit_price"
                            required
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="order_date" value="Tanggal Order" />
                        <x-text-input
                            id="order_date"
                            name="order_date"
                            type="date"
                            class="mt-1 block w-full"
                            x-model="orderingItem.order_date"
                            required
                        />
                    </div>
                    <div>
                        <x-input-label for="expected_date" value="Perkiraan Datang" />
                        <x-text-input
                            id="expected_date"
                            name="expected_date"
                            type="date"
                            class="mt-1 block w-full"
                            x-model="orderingItem.expected_date"
                            x-bind:min="orderingItem.order_date"
                        />
                        <p class="mt-1 text-xs text-slate-500">Opsional. Dipakai untuk menandai order yang terlambat.</p>
                    </div>
                </div>

                <div class="px-3.5 py-3 rounded-lg bg-slate-50 border border-slate-200/80 flex items-center justify-between text-sm">
                    <span class="text-slate-600">Total harga</span>
                    <span class="font-semibold text-slate-900" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format((Number(orderingItem.qty_ordered) || 0) * (Number(orderingItem.unit_price) || 0))"></span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <x-secondary-button @click="orderModalOpen = false">
                        Batal
                    </x-secondary-button>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg font-semibold text-xs tracking-wide transition cursor-pointer"
                    >
                        Tandai Sedang Diorder
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

