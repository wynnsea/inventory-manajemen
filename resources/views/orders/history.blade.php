@php
    $filterClass = 'w-full sm:w-44 px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-700 focus:border-blue-500 focus:outline-none';
@endphp

<x-app-layout title="Riwayat Order">
    <div class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div class="bg-white p-4 sm:px-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 shrink-0">
                    <x-icon name="bag" class="w-5 h-5" />
                </div>
                <div>
                    <div class="text-xs font-medium text-slate-500">Jumlah Order</div>
                    <div class="mt-0.5 text-2xl font-bold text-slate-900">{{ $totals['orders'] }}</div>
                </div>
            </div>
            <div class="bg-white p-4 sm:px-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 shrink-0">
                    <x-icon name="box" class="w-5 h-5" />
                </div>
                <div>
                    <div class="text-xs font-medium text-slate-500">Total Barang Diorder</div>
                    <div class="mt-0.5 text-2xl font-bold text-slate-900">{{ $totals['quantity'] }} <span class="text-sm font-normal text-slate-500">unit</span></div>
                </div>
            </div>
            <div class="bg-white p-4 sm:px-5 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 shrink-0">
                    <x-icon name="chart" class="w-5 h-5" />
                </div>
                <div>
                    <div class="text-xs font-medium text-slate-500">Total Harga Keseluruhan</div>
                    <div class="mt-0.5 text-2xl font-bold text-slate-900">{{ \App\Models\RestockOrder::formatRupiah($totals['amount']) }}</div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <form method="GET" action="{{ route('orders.history') }}" class="px-5 py-3.5 border-b border-slate-100 flex flex-col sm:flex-row flex-wrap gap-2">
                <select name="status" aria-label="Filter status order" onchange="this.form.submit()" class="{{ $filterClass }}">
                    <option value="">Semua Status</option>
                    <option value="{{ \App\Models\RestockOrder::STATUS_ORDERED }}" @selected($selectedStatus === \App\Models\RestockOrder::STATUS_ORDERED)>Sedang Diorder</option>
                    <option value="{{ \App\Models\RestockOrder::STATUS_RECEIVED }}" @selected($selectedStatus === \App\Models\RestockOrder::STATUS_RECEIVED)>Diterima</option>
                </select>

                <input type="month" name="month" value="{{ $selectedMonth }}" aria-label="Filter bulan order" onchange="this.form.submit()" class="{{ $filterClass }}">

                @if ($selectedStatus || $selectedMonth)
                    <a href="{{ route('orders.history') }}" class="self-center text-xs font-medium text-blue-600 hover:text-blue-700">Hapus filter</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-slate-50/60 text-xs font-medium text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Tanggal Order</th>
                            <th scope="col" class="px-4 py-3 font-medium">Barang</th>
                            <th scope="col" class="px-4 py-3 font-medium">Jumlah</th>
                            <th scope="col" class="px-4 py-3 font-medium">Harga Satuan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Total</th>
                            <th scope="col" class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($orders as $order)
                            <tr
                                x-show="matchesSearch(@js($order->item->name))"
                                class="block md:table-row p-4 md:p-0 space-y-1.5 md:space-y-0"
                            >
                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle whitespace-nowrap">
                                    <div class="text-slate-900">{{ $order->order_date->translatedFormat('l, d M Y') }}</div>
                                    <div class="text-xs text-slate-500">{{ $order->orderDateLabel() }}</div>
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle font-semibold text-slate-900">
                                    {{ $order->item->name }}
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap text-slate-700">
                                    <span class="md:hidden text-xs text-slate-500">Jumlah</span>
                                    {{ $order->qty_ordered }} {{ $order->item->unit }}
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap text-slate-700">
                                    <span class="md:hidden text-xs text-slate-500">Harga satuan</span>
                                    <x-rupiah :amount="$order->unit_price" />
                                </td>

                                <td class="block md:table-cell md:px-4 md:py-3.5 align-middle whitespace-nowrap">
                                    <span class="md:hidden text-xs text-slate-500">Total</span>
                                    <x-rupiah :amount="$order->totalPrice()" class="font-semibold text-slate-900" />
                                </td>

                                <td class="block md:table-cell md:px-5 md:py-3.5 align-middle whitespace-nowrap">
                                    @if ($order->status === \App\Models\RestockOrder::STATUS_RECEIVED)
                                        <x-status-badge variant="ready">Diterima</x-status-badge>
                                        <div class="mt-1 text-xs text-slate-500">{{ $order->received_at?->translatedFormat('d M Y, H:i') }}</div>
                                        @if ($order->receipt_photo_path)
                                            <a href="{{ route('restock-orders.receipt-photo', $order) }}" target="_blank" rel="noopener" class="mt-1.5 inline-flex items-center gap-2 text-xs font-medium text-blue-600 hover:text-blue-700">
                                                <img src="{{ route('restock-orders.receipt-photo', $order) }}" alt="Foto bukti {{ $order->item->name }}" loading="lazy" class="h-10 w-14 rounded border border-slate-200 object-cover">
                                                Lihat foto
                                            </a>
                                        @else
                                            <div class="mt-1 text-xs text-slate-400">Tanpa foto bukti</div>
                                        @endif
                                    @else
                                        <x-status-badge variant="on-order">Sedang Diorder</x-status-badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada order untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
