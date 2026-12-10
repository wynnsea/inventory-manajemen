@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
@endphp

@if ($user?->isAdmin())
    <div
        x-show="orderModalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
        @keydown.escape.window="orderModalOpen = false"
    >
        <div
            @click.outside="orderModalOpen = false"
            x-transition
            class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-float max-h-[92vh] overflow-y-auto"
        >
            <div class="px-6 pt-5 pb-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                        <x-icon name="cart" class="w-5 h-5" />
                    </span>
                    <h2 class="text-base font-bold text-ink">Buat Order Barang</h2>
                </div>
                <button type="button" @click="orderModalOpen = false" class="text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg p-1.5 cursor-pointer transition" aria-label="Tutup">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <form method="POST" :action="orderingItem.actionUrl" class="p-6 space-y-4">
                @csrf

                <div class="p-4 rounded-2xl bg-gradient-to-br from-brand-50 to-white border border-brand-100 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs text-slate-500">Nama Barang</div>
                        <div class="text-sm font-semibold text-slate-900" x-text="orderingItem.name"></div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-xs text-slate-500">Sisa Stok</div>
                        <div class="text-sm font-semibold text-slate-900" x-text="orderingItem.ready_stock + ' ' + orderingItem.unit"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="order_qty" value="Jumlah Diorder" />
                        <div class="relative mt-1">
                            <x-text-input id="order_qty" name="qty_ordered" type="number" min="1" class="block w-full pr-12" x-model="orderingItem.qty_ordered" required />
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400" x-text="orderingItem.unit"></span>
                        </div>
                    </div>
                    <div>
                        <x-input-label for="order_unit_price" value="Harga Satuan (Rp)" />
                        <x-text-input id="order_unit_price" name="unit_price" type="number" min="0" step="1" class="mt-1 block w-full" placeholder="Contoh: 285000" x-model="orderingItem.unit_price" required />
                    </div>
                </div>

                <div>
                    <x-input-label for="order_date" value="Tanggal Order" />
                    <x-text-input id="order_date" name="order_date" type="date" class="mt-1 block w-full" x-model="orderingItem.order_date" required />
                </div>

                <div class="px-4 py-3 rounded-2xl bg-brand-600 text-white flex items-center justify-between text-sm">
                    <span class="text-white/70">Total harga</span>
                    <span class="font-bold" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format((Number(orderingItem.qty_ordered) || 0) * (Number(orderingItem.unit_price) || 0))"></span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <x-secondary-button @click="orderModalOpen = false">Batal</x-secondary-button>
                    <x-primary-button>Buat Order</x-primary-button>
                </div>
            </form>
        </div>
    </div>
@endif
