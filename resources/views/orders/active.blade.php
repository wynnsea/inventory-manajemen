@php
    /** @var \App\Models\User $user */
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $canReceive = $isAdmin || $user->isStaff();
@endphp

<x-app-layout title="Sedang Diorder">
    <div
        x-data="{
            categoryFilter: @js((string) request('category', 'all')),
            supplierFilter: 'all',
            cancelModalOpen: false,
            cancellingOrder: { name: '', quantity: '', removeUrl: '', cancelUrl: '' },
            cancelChoice: 'mistake',
            cancelReason: '',
            openCancelModal(order) {
                this.cancellingOrder = order;
                this.cancelChoice = 'mistake';
                this.cancelReason = '';
                this.cancelModalOpen = true;
            },
            rescheduleModalOpen: false,
            reschedulingOrder: { name: '', order_date: '', expected_date: '', actionUrl: '' },
            openRescheduleModal(order) {
                this.reschedulingOrder = order;
                this.rescheduleModalOpen = true;
            },
            receiveModalOpen: false,
            receivingOrder: { name: '', quantity: '', remaining: 0, unit: '', unit_price: '', actionUrl: '' },
            openReceiveModal(order) {
                this.receivingOrder = order;
                this.receiveModalOpen = true;
                this.$dispatch('receive-modal-opened');
            },
            matchesItem(name, categoryId, supplierName = '') {
                const matchesCat = this.categoryFilter === 'all' || String(categoryId) === String(this.categoryFilter);
                if (!matchesCat) return false;
                const matchesSup = this.supplierFilter === 'all' || String(supplierName) === String(this.supplierFilter);
                if (!matchesSup) return false;
                return this.matchesSearch(name);
            }
        }"
    >
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold">
                    {{ $orders->count() }} order aktif
                </span>
                <x-category-filter :categories="$categories" />
                @if (isset($supplierNames) && $supplierNames->isNotEmpty())
                    <select
                        x-model="supplierFilter"
                        aria-label="Filter supplier"
                        class="px-3 py-1.5 text-xs font-medium bg-white border border-slate-200 rounded-full text-slate-700 focus:border-blue-500 focus:outline-none"
                    >
                        <option value="all">Semua Supplier</option>
                        @foreach ($supplierNames as $supName)
                            <option value="{{ $supName }}">{{ $supName }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50/60 text-xs font-medium text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-3 font-medium">Jumlah</th>
                            <th scope="col" class="px-4 py-3 font-medium">Total Harga</th>
                            <th scope="col" class="px-4 py-3 font-medium">Tanggal Order</th>
                            @if ($canReceive)
                                <th scope="col" class="px-5 py-3 font-medium text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($orders as $order)
                            @php
                                $supplierPhone = $order->item->supplier?->phone;
                                $cleanPhone = $supplierPhone ? preg_replace('/[^0-9]/', '', $supplierPhone) : '';
                                if (str_starts_with($cleanPhone, '0')) {
                                    $cleanPhone = '62' . substr($cleanPhone, 1);
                                }
                            @endphp
                            <tr
                                x-show="matchesItem(@js($order->item->name . ' ' . ($order->item->category?->name ?? '') . ' ' . ($order->supplier_name ?? '')), @js($order->item->category_id ?? ''), @js($order->supplier_name ?? ''))"
                                class="block md:table-row p-4 md:p-0 space-y-2 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="font-medium text-slate-900">{{ $order->item->name }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $order->item->category?->name ?? 'Tanpa Kategori' }} ·
                                        sisa <span class="{{ $order->item->isOutOfStock() ? 'font-medium text-rose-700' : '' }}">{{ $order->item->ready_stock }} {{ $order->item->unit }}</span>
                                    </div>
                                    @if ($order->supplier_name)
                                        <div class="text-xs text-slate-400 flex flex-wrap items-center gap-1.5 mt-0.5">
                                            <span>dari {{ $order->supplier_name }}</span>
                                            @if ($cleanPhone !== '')
                                                <a
                                                    href="https://wa.me/{{ $cleanPhone }}?text={{ rawurlencode('Halo ' . $order->supplier_name . ', mohon info status pengiriman order ' . $order->item->name . ' (' . $order->remainingQty() . ' ' . $order->item->unit . ') tanggal ' . $order->order_date->translatedFormat('d M Y') . '. Terima kasih.') }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="inline-flex items-center gap-1 text-emerald-700 hover:text-emerald-800 font-semibold"
                                                >
                                                    · Hubungi WA
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <x-status-badge variant="on-order">+{{ $order->remainingQty() }} {{ $order->item->unit }}</x-status-badge>
                                    @if ($order->isPartiallyReceived())
                                        <div class="mt-1 text-xs text-emerald-700">Diterima {{ $order->qty_received }} / {{ $order->qty_ordered }}</div>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <x-rupiah :amount="$order->totalPrice()" class="font-medium text-slate-900" />
                                    <div class="text-xs text-slate-500">
                                        @if ($order->unit_price === null)
                                            Belum ada harga
                                        @else
                                            {{ $order->qty_ordered }} × <x-rupiah :amount="$order->unit_price" />
                                        @endif
                                    </div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <div class="text-slate-900">{{ $order->order_date->translatedFormat('l, d M Y') }}</div>
                                    <div class="text-xs text-slate-500">{{ $order->orderDateLabel() }}</div>
                                    @if ($order->expected_date)
                                        <div class="mt-1 text-xs {{ $order->isLate() ? 'text-rose-700' : 'text-slate-500' }}">
                                            Perkiraan datang {{ $order->expected_date->translatedFormat('D, d M') }}
                                        </div>
                                    @endif
                                    @if ($order->isLate())
                                        <x-status-badge variant="out-of-stock" class="mt-1">Terlambat {{ $order->daysLate() }} hari</x-status-badge>
                                    @endif
                                </td>

                                @if ($canReceive)
                                    <td class="block md:table-cell md:px-4 md:py-3 align-middle md:text-right whitespace-nowrap">
                                        <div class="flex items-center md:justify-end gap-1.5">
                                            <button
                                                type="button"
                                                @click="openReceiveModal({
                                                    name: @js($order->item->name),
                                                    quantity: @js('sisa ' . $order->remainingQty() . ' ' . $order->item->unit),
                                                    remaining: {{ $order->remainingQty() }},
                                                    unit: @js($order->item->unit),
                                                    unit_price: @js($order->unit_price ?? ''),
                                                    actionUrl: @js(route('restock-orders.receive', $order))
                                                })"
                                                class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium transition cursor-pointer"
                                            >
                                                Konfirmasi Barang Datang
                                            </button>
                                            @if ($isAdmin)
                                                <button
                                                    type="button"
                                                    @click="openRescheduleModal({
                                                        name: @js($order->item->name),
                                                        order_date: @js($order->order_date->toDateString()),
                                                        expected_date: @js($order->expected_date?->toDateString() ?? today()->addDays(2)->toDateString()),
                                                        actionUrl: @js(route('restock-orders.update-expected-date', $order))
                                                    })"
                                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium transition cursor-pointer"
                                                    title="Ubah Tanggal Perkiraan Datang"
                                                >
                                                    Ubah ETA
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openCancelModal({
                                                        name: @js($order->item->name),
                                                        quantity: @js('+' . $order->qty_ordered . ' ' . $order->item->unit),
                                                        removeUrl: @js(route('restock-orders.destroy', $order)),
                                                        cancelUrl: @js(route('restock-orders.cancel', $order))
                                                    })"
                                                    class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-rose-50 hover:text-rose-700 text-slate-600 text-xs font-medium transition cursor-pointer"
                                                >
                                                    Batalkan
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canReceive ? 5 : 4 }}" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Tidak ada pesanan aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($orders->isNotEmpty())
                        @php
                            $unpricedOrders = $orders->whereNull('unit_price')->count();
                        @endphp
                        <tfoot class="bg-slate-50 border-t border-slate-200 text-sm">
                            <tr class="block md:table-row p-4 md:p-0">
                                <td colspan="2" class="block md:table-cell md:px-4 md:py-3 text-slate-700">
                                    <span class="font-medium">Total {{ $orders->count() }} order aktif</span>
                                    · {{ $orders->sum('qty_ordered') }} unit
                                    @if ($unpricedOrders > 0)
                                        <span class="text-xs text-slate-500">({{ $unpricedOrders }} belum ada harga)</span>
                                    @endif
                                </td>
                                <td class="block md:table-cell md:px-4 md:py-3 whitespace-nowrap">
                                    <x-rupiah :amount="$orders->sum(fn ($order) => $order->totalPrice() ?? 0)" class="font-semibold text-slate-900" />
                                </td>
                                <td colspan="{{ $canReceive ? 2 : 1 }}" class="hidden md:table-cell"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        @if ($canReceive)
            <div
                x-show="receiveModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
                @keydown.escape.window="receiveModalOpen = false"
            >
                    <div
                        x-data="receiptPhotoPicker"
                        @receive-modal-opened.window="reset()"
                        @click.outside="receiveModalOpen = false"
                        x-transition
                        class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold text-slate-900">Konfirmasi Barang Datang</h2>
                                <p class="text-xs text-slate-500"><span x-text="receivingOrder.name"></span> · <span x-text="receivingOrder.quantity"></span></p>
                            </div>
                            <button type="button" @click="receiveModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                                <x-icon name="x" class="w-5 h-5" />
                            </button>
                        </div>

                        <form method="POST" :action="receivingOrder.actionUrl" enctype="multipart/form-data" x-ref="form" class="p-6 space-y-4" @submit="submit($event)">
                            @csrf
                            @method('PATCH')
                            <input type="file" name="receipt_photo" x-ref="photo" class="hidden">

                            <div>
                                <x-input-label for="receive_quantity" value="Jumlah yang Datang" />
                                <div class="relative mt-1">
                                    <x-text-input
                                        id="receive_quantity"
                                        name="quantity"
                                        type="number"
                                        min="1"
                                        x-bind:max="receivingOrder.remaining"
                                        x-bind:value="receivingOrder.remaining"
                                        class="block w-full pr-16"
                                        required
                                    />
                                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-slate-400" x-text="receivingOrder.unit"></span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">Sisa order <span class="font-medium text-slate-700" x-text="receivingOrder.remaining + ' ' + receivingOrder.unit"></span>. Kalau datang sebagian, isi yang datang saja; sisanya tetap Sedang Diorder.</p>
                            </div>

                            <div>
                                <p class="text-sm font-medium text-slate-700">Foto Bukti Barang</p>
                                <p class="text-xs text-slate-500">Wajib. Foto barang yang baru datang, sebaiknya terlihat jumlah dan kemasannya.</p>

                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Pratinjau foto bukti barang datang" class="mt-2 w-full max-h-64 object-contain rounded-lg border border-slate-200 bg-slate-50">
                                </template>

                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <label class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium cursor-pointer transition">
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

                            @if ($isAdmin)
                                <div>
                                    <x-input-label for="receive_unit_price" value="Harga Satuan Sesuai Nota (Rp, Opsional)" />
                                    <x-text-input
                                        id="receive_unit_price"
                                        name="unit_price"
                                        type="number"
                                        min="0"
                                        step="1"
                                        x-model="receivingOrder.unit_price"
                                        class="mt-1 block w-full"
                                        placeholder="Sesuaikan jika harga di nota berbeda"
                                    />
                                    <p class="mt-1 text-xs text-slate-500">Ubah jika harga di faktur/nota supplier berubah dari estimasi saat order.</p>
                                </div>
                            @endif

                            <div>
                                <x-input-label for="receipt_expires_at" value="Tanggal Kedaluwarsa (Opsional)" />
                                <x-text-input id="receipt_expires_at" name="expires_at" type="date" min="{{ today()->toDateString() }}" class="mt-1 block w-full" />
                                <p class="mt-1 text-xs text-slate-500">Isi untuk bahan yang punya masa simpan, supaya muncul peringatan sebelum kedaluwarsa.</p>
                            </div>

                            <div>
                                <x-input-label for="receipt_note" value="Catatan (Opsional)" />
                                <x-text-input id="receipt_note" name="receipt_note" type="text" maxlength="255" class="mt-1 block w-full" placeholder="Contoh: satu karton penyok" />
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                                <x-secondary-button @click="receiveModalOpen = false">Batal</x-secondary-button>
                                <button
                                    type="submit"
                                    :disabled="processing || submitting"
                                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <span x-text="submitting ? 'Menyimpan…' : 'Simpan & Tambah Stok'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
            </div>
        @endif

        @if ($isAdmin)
            <div
            x-show="cancelModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="cancelModalOpen = false"
        >
            <div
                @click.outside="cancelModalOpen = false"
                x-transition
                class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
            >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">Batalkan Order</h2>
                            <p class="text-xs text-slate-500"><span x-text="cancellingOrder.name"></span> · <span x-text="cancellingOrder.quantity"></span></p>
                        </div>
                        <button type="button" @click="cancelModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" :action="cancelChoice === 'mistake' ? cancellingOrder.removeUrl : cancellingOrder.cancelUrl" class="p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="_method" :value="cancelChoice === 'mistake' ? 'DELETE' : 'PATCH'">

                        <fieldset class="space-y-2">
                            <legend class="mb-2 text-sm font-medium text-slate-700">Kenapa order ini dibatalkan?</legend>
                            <label class="flex gap-3 p-3 rounded-lg border cursor-pointer transition" :class="cancelChoice === 'mistake' ? 'border-blue-500 bg-blue-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" value="mistake" x-model="cancelChoice" class="mt-0.5 text-blue-600 focus:ring-blue-600">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Salah input / tidak sengaja</span>
                                <span class="block text-xs text-slate-500">Order dihapus dan tidak muncul di Riwayat Order. Jejaknya tetap ada di Track Record.</span>
                            </span>
                        </label>
                            <label class="flex gap-3 p-3 rounded-lg border cursor-pointer transition" :class="cancelChoice === 'cancelled' ? 'border-blue-500 bg-blue-50/60' : 'border-slate-200 hover:bg-slate-50'">
                            <input type="radio" value="cancelled" x-model="cancelChoice" class="mt-0.5 text-blue-600 focus:ring-blue-600">
                            <span>
                                <span class="block text-sm font-medium text-slate-900">Order memang dibatalkan</span>
                                <span class="block text-xs text-slate-500">Misalnya supplier batal atau tidak jadi beli. Tetap tercatat di Riwayat Order sebagai Dibatalkan, tidak dihitung di total.</span>
                            </span>
                        </label>
                        </fieldset>

                        <div x-show="cancelChoice === 'cancelled'">
                            <x-input-label for="cancel_reason" value="Alasan pembatalan" />
                            <textarea
                                id="cancel_reason"
                                name="reason"
                                rows="2"
                                maxlength="255"
                                x-model="cancelReason"
                                :required="cancelChoice === 'cancelled'"
                                :disabled="cancelChoice !== 'cancelled'"
                                placeholder="Contoh: supplier kehabisan stok"
                                class="mt-1 block w-full border border-slate-200 bg-white text-slate-900 text-sm rounded-lg px-3 py-2 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/10 focus:outline-none"
                            ></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="cancelModalOpen = false">Kembali</x-secondary-button>
                            <button type="submit" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-medium transition cursor-pointer">
                                <span x-text="cancelChoice === 'mistake' ? 'Hapus Order' : 'Batalkan Order'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Ubah Perkiraan Datang (ETA) -->
            <div
                x-show="rescheduleModalOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
                @keydown.escape.window="rescheduleModalOpen = false"
            >
                <div
                    @click.outside="rescheduleModalOpen = false"
                    x-transition
                    class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
                >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">Ubah Perkiraan Datang (ETA)</h2>
                            <p class="text-xs text-slate-500" x-text="reschedulingOrder.name"></p>
                        </div>
                        <button type="button" @click="rescheduleModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" :action="reschedulingOrder.actionUrl" class="p-6 space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <x-input-label for="reschedule_expected_date" value="Tanggal Perkiraan Datang Baru" />
                            <x-text-input
                                id="reschedule_expected_date"
                                name="expected_date"
                                type="date"
                                x-bind:min="reschedulingOrder.order_date"
                                x-model="reschedulingOrder.expected_date"
                                class="mt-1 block w-full"
                                required
                            />
                        </div>

                        <div>
                            <x-input-label for="reschedule_note" value="Catatan PerubahanJadwal (Opsional)" />
                            <x-text-input
                                id="reschedule_note"
                                name="note"
                                type="text"
                                maxlength="150"
                                class="mt-1 block w-full"
                                placeholder="Contoh: konfirmasi supplier pengiriman mundur 2 hari"
                            />
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="rescheduleModalOpen = false">Batal</x-secondary-button>
                            <x-primary-button>Simpan Jadwal</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
