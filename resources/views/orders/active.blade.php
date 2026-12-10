@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
@endphp

<x-app-layout title="Sedang Diorder">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            receiveModalOpen: false,
            receivingOrder: { name: '', quantity: '', actionUrl: '' },
            deleteModalOpen: false,
            deletingOrder: { name: '', quantity: '', actionUrl: '' },
            openReceiveModal(order) {
                this.receivingOrder = order;
                this.receiveModalOpen = true;
                this.$dispatch('receive-modal-opened');
            },
            openDeleteModal(order) {
                this.deletingOrder = order;
                this.deleteModalOpen = true;
            },
            matchesItem(name, categoryId) {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                return matchesCat && this.matchesSearch(name);
            }
        }"
    >
        <div class="bg-white rounded-3xl shadow-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-full bg-brand-50 text-brand-700 text-xs font-semibold">{{ $orders->count() }} order aktif</span>
                <x-category-filter :categories="$categories" />
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-canvas/70 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-3 font-medium">Jumlah</th>
                            <th scope="col" class="px-4 py-3 font-medium">Total Harga</th>
                            <th scope="col" class="px-4 py-3 font-medium">Tanggal Order</th>
                            @if ($isAdmin)
                                <th scope="col" class="px-5 py-3 font-medium text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($orders as $order)
                            @php
                                $categoryName = $order->item->category?->name ?? 'Tanpa Kategori';
                                $quantityLabel = $order->qty_ordered . ' ' . $order->item->unit;
                            @endphp
                            <tr
                                x-show="matchesItem(@js($order->item->name . ' ' . $categoryName), @js($order->item->category_id ?? ''))"
                                class="block md:table-row p-4 md:p-0 hover:bg-canvas/50 transition space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle">
                                    <div class="font-semibold text-slate-900">{{ $order->item->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $categoryName }} · stok sekarang {{ $order->item->ready_stock }} {{ $order->item->unit }}</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <span class="font-semibold text-brand-700">+{{ $quantityLabel }}</span>
                                    @if ($order->unit_price !== null)
                                        <div class="text-xs text-slate-500">@ <x-rupiah :amount="$order->unit_price" /></div>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <x-rupiah :amount="$order->totalPrice()" class="font-semibold text-slate-900" />
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <div class="text-slate-700">{{ $order->order_date->translatedFormat('d M Y') }}</div>
                                    <div class="text-xs text-slate-500">{{ $order->orderDateLabel() }}</div>
                                </td>

                                @if ($isAdmin)
                                    <td class="block md:table-cell md:px-5 md:py-3.5 align-middle whitespace-nowrap">
                                        <div class="flex items-center md:justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="openReceiveModal({
                                                    name: @js($order->item->name),
                                                    quantity: @js($quantityLabel),
                                                    actionUrl: @js(route('restock-orders.receive', $order))
                                                })"
                                                class="px-4 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition cursor-pointer"
                                            >
                                                Konfirmasi Barang Datang
                                            </button>
                                            <button
                                                type="button"
                                                @click="openDeleteModal({
                                                    name: @js($order->item->name),
                                                    quantity: @js($quantityLabel),
                                                    actionUrl: @js(route('restock-orders.destroy', $order))
                                                })"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-full text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Order"
                                                aria-label="Hapus Order"
                                            >
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 5 : 4 }}" class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada barang yang sedang diorder.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($orders->isNotEmpty())
                        <tfoot class="bg-canvas/60 border-t border-slate-100 text-sm">
                            <tr class="block md:table-row p-4 md:p-0">
                                <td colspan="2" class="block md:table-cell md:px-5 md:py-3 text-slate-700">
                                    <span class="font-medium">Total {{ $orders->count() }} order aktif</span> · {{ $orders->sum('qty_ordered') }} unit
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 whitespace-nowrap">
                                    <x-rupiah :amount="$orders->sum(fn ($order) => $order->totalPrice() ?? 0)" class="font-semibold text-slate-900" />
                                </td>
                                <td colspan="{{ $isAdmin ? 2 : 1 }}" class="hidden md:table-cell"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        @if ($isAdmin)
            <!-- Modal Konfirmasi Barang Datang -->
            <div
                x-show="receiveModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="receiveModalOpen = false"
            >
                <div
                    x-data="receiptPhotoPicker"
                    @receive-modal-opened.window="reset()"
                    @click.outside="receiveModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-float max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-ink">Konfirmasi Barang Datang</h2>
                            <p class="text-xs text-slate-500"><span x-text="receivingOrder.name"></span> · <span x-text="receivingOrder.quantity"></span></p>
                        </div>
                        <button type="button" @click="receiveModalOpen = false" class="text-slate-400 hover:text-ink hover:bg-canvas rounded-lg p-1.5 cursor-pointer transition" aria-label="Tutup">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" :action="receivingOrder.actionUrl" enctype="multipart/form-data" x-ref="form" class="p-6 space-y-4" @submit="submit($event)">
                        @csrf
                        @method('PATCH')
                        <input type="file" name="receipt_photo" x-ref="photo" class="hidden">

                        <p class="text-sm text-slate-600">
                            Stok akan bertambah <span class="font-semibold text-slate-900" x-text="receivingOrder.quantity"></span> setelah disimpan.
                        </p>

                        <div>
                            <p class="text-sm font-medium text-slate-700">Foto Bukti Barang</p>
                            <p class="text-xs text-slate-500">Wajib. Foto barang yang baru datang, sebaiknya terlihat jumlah dan kemasannya.</p>

                            <img x-show="previewUrl" :src="previewUrl" alt="Pratinjau foto bukti barang datang" class="mt-2 w-full max-h-64 object-contain rounded-lg border border-slate-200 bg-slate-50">

                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <label class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-medium cursor-pointer transition">
                                    <input type="file" accept="image/*" capture="environment" class="sr-only" @change="pick($event)">
                                    <span x-text="previewUrl ? 'Ambil Ulang' : 'Ambil Foto'"></span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium cursor-pointer transition">
                                    <input type="file" accept="image/*" class="sr-only" @change="pick($event)">
                                    Pilih dari Galeri
                                </label>
                            </div>

                            <p x-show="processing" class="mt-1.5 text-xs text-slate-500">Memproses foto…</p>
                            <p x-show="error" x-text="error" role="alert" class="mt-1.5 text-xs font-medium text-rose-700"></p>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="receiveModalOpen = false">Batal</x-secondary-button>
                            <button
                                type="submit"
                                :disabled="processing || submitting"
                                class="inline-flex items-center justify-center px-4 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-medium transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span x-text="submitting ? 'Menyimpan…' : 'Simpan & Tambah Stok'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Hapus Order -->
            <div
                x-show="deleteModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-ink/40 backdrop-blur-sm"
                @keydown.escape.window="deleteModalOpen = false"
            >
                <div
                    @click.outside="deleteModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-sm bg-white rounded-t-3xl sm:rounded-3xl shadow-float p-6"
                >
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-rose-50 flex items-center justify-center text-rose-600 shrink-0">
                            <x-icon name="warning" class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-ink">Hapus Order?</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Order <strong class="text-slate-800" x-text="deletingOrder.name"></strong> (<span x-text="deletingOrder.quantity"></span>) dihapus. Stok tidak berubah.
                            </p>
                        </div>
                    </div>

                    <form method="POST" :action="deletingOrder.actionUrl" class="mt-5 flex items-center justify-end gap-2">
                        @csrf
                        @method('DELETE')
                        <x-secondary-button @click="deleteModalOpen = false">Batal</x-secondary-button>
                        <x-danger-button>Ya, Hapus</x-danger-button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
