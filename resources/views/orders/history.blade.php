@php
    $isAdmin = auth()->user()->isAdmin();
@endphp

<x-app-layout title="Riwayat Order">
    <div
        x-data="{
            revertModalOpen: false,
            revertingOrder: { name: '', quantity: '', actionUrl: '' },
            openRevertModal(order) {
                this.revertingOrder = order;
                this.revertModalOpen = true;
            }
        }"
        class="space-y-4"
    >
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div class="bg-gradient-to-r from-indigo-50/80 via-blue-50/40 to-white p-4 sm:px-5 rounded-2xl border border-indigo-100/90 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-full bg-white shadow-xs ring-1 ring-slate-900/5 flex items-center justify-center text-indigo-600 shrink-0">
                    <x-icon name="bag" class="w-5 h-5" />
                </div>
                <div>
                    <div class="text-xs font-medium text-slate-500">Jumlah Order</div>
                    <div class="mt-0.5 text-2xl font-bold text-slate-900">{{ $totals['orders'] }}</div>
                    @if ($totals['cancelled'] > 0)
                        <p class="mt-0.5 text-xs text-slate-500">{{ $totals['cancelled'] }} order dibatalkan (tidak dihitung)</p>
                    @endif
                </div>
            </div>
            <div class="bg-gradient-to-r from-emerald-50/80 via-teal-50/40 to-white p-4 sm:px-5 rounded-2xl border border-emerald-100/90 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-full bg-white shadow-xs ring-1 ring-slate-900/5 flex items-center justify-center text-emerald-600 shrink-0">
                    <x-icon name="box" class="w-5 h-5" />
                </div>
                <div>
                    <div class="text-xs font-medium text-slate-500">Total Barang Diorder</div>
                    <div class="mt-0.5 text-2xl font-bold text-slate-900">{{ $totals['quantity'] }} <span class="text-sm font-normal text-slate-500">unit</span></div>
                </div>
            </div>
            <div class="bg-gradient-to-r from-amber-50/80 via-orange-50/40 to-white p-4 sm:px-5 rounded-2xl border border-amber-100/90 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-full bg-white shadow-xs ring-1 ring-slate-900/5 flex items-center justify-center text-amber-600 shrink-0">
                    <x-icon name="chart" class="w-5 h-5" />
                </div>
                <div>
                    <div class="text-xs font-medium text-slate-500">Total Harga Keseluruhan</div>
                    <div class="mt-0.5 text-2xl font-bold text-slate-900">{{ \App\Models\RestockOrder::formatRupiah($totals['amount']) }}</div>
                    @if ($totals['unpriced'] > 0)
                        <p class="mt-0.5 text-xs text-slate-500">{{ $totals['unpriced'] }} order belum ada harga</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <form method="GET" action="{{ route('orders.history') }}" class="px-4 py-3 border-b border-slate-200 flex flex-col sm:flex-row flex-wrap gap-2">
                <select
                    name="status"
                    aria-label="Filter status order"
                    onchange="this.form.submit()"
                    class="w-full sm:w-44 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-500 focus:outline-none"
                >
                    <option value="">Semua Status</option>
                    <option value="{{ \App\Models\RestockOrder::STATUS_ORDERED }}" @selected($selectedStatus === \App\Models\RestockOrder::STATUS_ORDERED)>Sedang Diorder</option>
                    <option value="{{ \App\Models\RestockOrder::STATUS_RECEIVED }}" @selected($selectedStatus === \App\Models\RestockOrder::STATUS_RECEIVED)>Diterima</option>
                    <option value="{{ \App\Models\RestockOrder::STATUS_CANCELLED }}" @selected($selectedStatus === \App\Models\RestockOrder::STATUS_CANCELLED)>Dibatalkan</option>
                </select>

                @if (isset($supplierNames) && $supplierNames->isNotEmpty())
                    <select
                        name="supplier"
                        aria-label="Filter supplier order"
                        onchange="this.form.submit()"
                        class="w-full sm:w-52 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-500 focus:outline-none"
                    >
                        <option value="">Semua Supplier</option>
                        @foreach ($supplierNames as $supName)
                            <option value="{{ $supName }}" @selected(($selectedSupplier ?? null) === $supName)>{{ $supName }}</option>
                        @endforeach
                    </select>
                @endif

                <input
                    type="month"
                    name="month"
                    value="{{ $selectedMonth }}"
                    aria-label="Filter bulan order"
                    onchange="this.form.submit()"
                    class="w-full sm:w-44 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-500 focus:outline-none"
                >

                @if ($selectedStatus || $selectedMonth || ($selectedSupplier ?? null))
                    <a href="{{ route('orders.history') }}" class="self-center text-xs font-medium text-blue-600 hover:text-blue-700">Hapus filter</a>
                @endif

                <div class="sm:ms-auto self-center flex items-center gap-2">
                    <button
                        type="button"
                        onclick="window.print()"
                        class="print:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition cursor-pointer"
                    >
                        <x-icon name="clipboard" class="w-4 h-4" />
                        Cetak
                    </button>
                    <a
                        href="{{ route('orders.history.export', request()->only('status', 'month', 'supplier')) }}"
                        class="print:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium transition"
                    >
                        <x-icon name="download" class="w-4 h-4" />
                        Unduh CSV
                    </a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50 text-xs font-medium text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Tanggal Order</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Jumlah</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Harga Satuan</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Total</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($orders as $order)
                            <tr
                                x-show="matchesSearch(@js($order->item->name))"
                                class="block md:table-row p-4 md:p-0 space-y-1.5 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <div class="text-slate-900">{{ $order->order_date->translatedFormat('l, d M Y') }}</div>
                                    <div class="text-xs text-slate-500">{{ $order->orderDateLabel() }}</div>
                                    @if ($order->isLate())
                                        <x-status-badge variant="out-of-stock" class="mt-1">Terlambat {{ $order->daysLate() }} hari</x-status-badge>
                                    @elseif ($order->expected_date && $order->status === \App\Models\RestockOrder::STATUS_ORDERED)
                                        <div class="mt-1 text-xs text-slate-500">Perkiraan datang {{ $order->expected_date->translatedFormat('D, d M') }}</div>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle">
                                    <div class="font-medium text-slate-900">{{ $order->item->name }}</div>
                                    @if ($order->supplier_name)
                                        <div class="text-xs text-slate-500">dari {{ $order->supplier_name }}</div>
                                    @endif
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-slate-700">
                                    <span class="md:hidden text-xs text-slate-500">Jumlah</span>
                                    {{ $order->qty_ordered }} {{ $order->item->unit }}
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap text-slate-700">
                                    <span class="md:hidden text-xs text-slate-500">Harga satuan</span>
                                    <x-rupiah :amount="$order->unit_price" />
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    <span class="md:hidden text-xs text-slate-500">Total</span>
                                    <x-rupiah :amount="$order->totalPrice()" :class="$order->status === \App\Models\RestockOrder::STATUS_CANCELLED ? 'text-slate-400 line-through' : 'font-medium text-slate-900'" />
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3 align-middle whitespace-nowrap">
                                    @if ($order->status === \App\Models\RestockOrder::STATUS_RECEIVED || $order->isPartiallyReceived())
                                        @if ($order->status === \App\Models\RestockOrder::STATUS_RECEIVED)
                                            <x-status-badge variant="ready">Diterima</x-status-badge>
                                        @else
                                            <x-status-badge variant="on-order">Diterima {{ $order->qty_received }} dari {{ $order->qty_ordered }}</x-status-badge>
                                        @endif
                                        @if ($order->receipts->count() > 1)
                                            <div class="mt-1 text-xs text-slate-500">Diterima {{ $order->receipts->count() }} kali</div>
                                        @endif
                                        @if ($order->receipts->isEmpty())
                                            @if ($order->receipt_photo_path)
                                                <a href="{{ route('restock-orders.receipt-photo', $order) }}" target="_blank" rel="noopener" class="mt-1.5 inline-flex items-center gap-2 text-xs font-medium text-blue-600 hover:text-blue-700">
                                                    <img src="{{ route('restock-orders.receipt-photo', $order) }}" alt="Foto bukti {{ $order->item->name }}" loading="lazy" class="h-10 w-14 rounded border border-slate-200 object-cover">
                                                    Lihat foto
                                                </a>
                                            @else
                                                <div class="mt-1 text-xs text-slate-400">Tanpa foto bukti</div>
                                            @endif
                                            @if ($order->receipt_note)
                                                <div class="mt-0.5 max-w-48 whitespace-normal text-xs text-slate-500">Catatan: {{ $order->receipt_note }}</div>
                                            @endif
                                        @endif
                                        @foreach ($order->receipts as $receipt)
                                            <div class="mt-1.5 flex items-start gap-2">
                                                @if ($receipt->receipt_photo_path)
                                                    <a href="{{ route('stock-movements.receipt-photo', $receipt) }}" target="_blank" rel="noopener" class="shrink-0">
                                                        <img src="{{ route('stock-movements.receipt-photo', $receipt) }}" alt="Foto bukti {{ $order->item->name }}" loading="lazy" class="h-10 w-14 rounded border border-slate-200 object-cover">
                                                    </a>
                                                @endif
                                                <div class="text-xs text-slate-500 max-w-48 whitespace-normal">
                                                    <div>+{{ $receipt->quantity }} {{ $receipt->unit }} · {{ $receipt->created_at->translatedFormat('d M Y, H:i') }}</div>
                                                    @if ($receipt->receipt_note)
                                                        <div>Catatan: {{ $receipt->receipt_note }}</div>
                                                    @endif
                                                    @unless ($receipt->receipt_photo_path)
                                                        <div class="text-slate-400">Tanpa foto bukti</div>
                                                    @endunless
                                                </div>
                                            </div>
                                        @endforeach
                                        @if ($isAdmin)
                                            <button
                                                type="button"
                                                @click="openRevertModal({
                                                    name: @js($order->item->name),
                                                    quantity: @js(($order->receipts->last()?->quantity ?? $order->qty_received) . ' ' . $order->item->unit),
                                                    actionUrl: @js(route('restock-orders.revert-receipt', $order))
                                                })"
                                                class="mt-1.5 block text-xs font-medium text-rose-700 hover:text-rose-800 cursor-pointer"
                                            >
                                                Batalkan penerimaan{{ $order->receipts->count() > 1 ? ' terakhir' : '' }}
                                            </button>
                                        @endif
                                    @elseif ($order->status === \App\Models\RestockOrder::STATUS_CANCELLED)
                                        <x-status-badge variant="cancelled">Dibatalkan</x-status-badge>
                                        @if ($order->qty_received > 0)
                                            <div class="mt-1 text-xs text-slate-500">Diterima {{ $order->qty_received }} dari {{ $order->qty_ordered }}, sisanya dibatalkan</div>
                                        @endif
                                        <div class="mt-1 text-xs text-slate-500">
                                            {{ $order->cancelled_at?->translatedFormat('d M Y, H:i') }}{{ $order->cancelledBy ? ' · ' . $order->cancelledBy->name : '' }}
                                        </div>
                                        @if ($order->cancel_reason)
                                            <div class="mt-0.5 max-w-48 whitespace-normal text-xs text-slate-500">Alasan: {{ $order->cancel_reason }}</div>
                                        @endif
                                    @else
                                        <x-status-badge variant="on-order">Sedang Diorder</x-status-badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                    Belum ada order untuk filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="px-4 py-3 border-t border-slate-200">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

        @if ($isAdmin)
            <div
            x-show="revertModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/50"
            @keydown.escape.window="revertModalOpen = false"
        >
            <div
                @click.outside="revertModalOpen = false"
                x-transition
                class="w-full sm:max-w-md bg-white rounded-t-xl sm:rounded-xl border border-slate-200 shadow-xl max-h-[92vh] overflow-y-auto"
            >
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">Batalkan Penerimaan</h2>
                            <p class="text-xs text-slate-500"><span x-text="revertingOrder.name"></span> · <span x-text="revertingOrder.quantity"></span></p>
                        </div>
                        <button type="button" @click="revertModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Tutup">
                            <x-icon name="x" class="w-5 h-5" />
                        </button>
                    </div>

                    <form method="POST" :action="revertingOrder.actionUrl" class="p-6 space-y-4">
                        @csrf
                        @method('PATCH')
                        <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800 space-y-1">
                            <p class="font-medium">Untuk konfirmasi "barang datang" yang salah klik.</p>
                            <p>Stok dikurangi lagi sebanyak <span class="font-medium" x-text="revertingOrder.quantity"></span>, order kembali ke Sedang Diorder, dan foto buktinya dihapus.</p>
                        </div>

                        <div>
                            <x-input-label for="revert_note" value="Catatan (Opsional)" />
                            <x-text-input id="revert_note" name="note" type="text" maxlength="100" class="mt-1 block w-full" placeholder="Contoh: yang datang ternyata order lain" />
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <x-secondary-button @click="revertModalOpen = false">Kembali</x-secondary-button>
                            <button type="submit" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-medium transition cursor-pointer">
                                Batalkan Penerimaan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
