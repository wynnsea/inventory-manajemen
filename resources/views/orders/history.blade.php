@php
    $filterClass = 'w-full sm:w-48 px-4 py-2 text-sm bg-white border border-slate-200 rounded-full shadow-2xs text-slate-700 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none cursor-pointer';
@endphp

<x-app-layout title="Riwayat Order">
    <div class="space-y-5">
        @php
            $summaryCards = [
                ['label' => 'Jumlah Order', 'value' => $totals['orders'], 'unit' => 'order', 'band' => 'bg-[#8fa8ff]', 'icon' => 'bag'],
                ['label' => 'Total Barang Diorder', 'value' => $totals['quantity'], 'unit' => 'unit', 'band' => 'bg-[#f6a974]', 'icon' => 'box'],
                ['label' => 'Total Harga Keseluruhan', 'value' => \App\Models\RestockOrder::formatRupiah($totals['amount']), 'unit' => null, 'band' => 'bg-[#7fe0a6]', 'icon' => 'chart'],
            ];
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            @foreach ($summaryCards as $card)
                <div class="rounded-3xl bg-white shadow-card overflow-hidden">
                    <div class="px-5 py-3 flex items-center justify-between gap-2 text-sm font-semibold text-ink {{ $card['band'] }}">
                        <span class="truncate">{{ $card['label'] }}</span>
                        <x-icon :name="$card['icon']" class="w-4 h-4 text-ink/60" />
                    </div>
                    <div class="px-5 py-4 flex items-baseline gap-2">
                        <span class="text-3xl font-bold tracking-tight text-ink">{{ $card['value'] }}</span>
                        @if ($card['unit'])
                            <span class="text-sm font-medium text-slate-400">{{ $card['unit'] }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="bg-white rounded-3xl shadow-card overflow-hidden">
            <form method="GET" action="{{ route('orders.history') }}" class="px-5 py-3.5 border-b border-slate-100 flex flex-col sm:flex-row flex-wrap gap-2">
                <select name="status" aria-label="Filter status order" onchange="this.form.submit()" class="{{ $filterClass }}">
                    <option value="">Semua Status</option>
                    <option value="{{ \App\Models\RestockOrder::STATUS_ORDERED }}" @selected($selectedStatus === \App\Models\RestockOrder::STATUS_ORDERED)>Sedang Diorder</option>
                    <option value="{{ \App\Models\RestockOrder::STATUS_RECEIVED }}" @selected($selectedStatus === \App\Models\RestockOrder::STATUS_RECEIVED)>Diterima</option>
                </select>

                <input type="month" name="month" value="{{ $selectedMonth }}" aria-label="Filter bulan order" onchange="this.form.submit()" class="{{ $filterClass }}">

                @if ($selectedStatus || $selectedMonth)
                    <a href="{{ route('orders.history') }}" class="self-center text-xs font-medium text-brand-600 hover:text-brand-700">Hapus filter</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left">
                    <thead class="hidden md:table-header-group bg-canvas/70 text-[11px] font-bold uppercase tracking-wider text-slate-400">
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
                                            <a href="{{ route('restock-orders.receipt-photo', $order) }}" target="_blank" rel="noopener" class="mt-1.5 inline-flex items-center gap-2 text-xs font-medium text-brand-600 hover:text-brand-700">
                                                <img src="{{ route('restock-orders.receipt-photo', $order) }}" alt="Foto bukti {{ $order->item->name }}" loading="lazy" class="h-10 w-14 rounded-lg object-cover ring-1 ring-slate-200">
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
