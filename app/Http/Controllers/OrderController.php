<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\RestockOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    /**
     * Display items that must be ordered (low/out of stock or manually flagged, not yet ordered).
     */
    public function needsOrder(): View
    {
        return view('orders.needs-order', [
            'items' => Item::needsRestock()
                ->withDailyUsage()
                ->with(['category', 'supplier', 'activeRestockOrders'])
                ->orderBy('ready_stock')
                ->orderBy('name')
                ->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display active restock orders that are still waiting for delivery.
     */
    public function active(): View
    {
        $orders = RestockOrder::ordered()
            ->with(['item.category', 'item.supplier'])
            ->orderByRaw('case when expected_date is not null and expected_date < ? then 0 else 1 end', [today()->toDateString()])
            ->orderBy('expected_date')
            ->latest('order_date')
            ->latest('id')
            ->get();

        return view('orders.active', [
            'orders' => $orders,
            'categories' => Category::orderBy('code')->get(),
            'supplierNames' => $orders->pluck('supplier_name')->filter()->unique()->sort()->values(),
        ]);
    }

    /**
     * Display items that are currently out of stock along with their procurement status.
     */
    public function outOfStock(): View
    {
        return view('orders.out-of-stock', [
            'items' => Item::outOfStock()
                ->withDailyUsage()
                ->with(['category', 'supplier', 'activeRestockOrders'])
                ->orderBy('name')
                ->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display every restock order (active and received) with its price and the totals of the filtered orders.
     */
    public function history(Request $request): View
    {
        ['query' => $filteredOrders, 'status' => $selectedStatus, 'month' => $selectedMonth, 'supplier' => $selectedSupplier] = $this->filteredHistory($request);

        $summary = (clone $filteredOrders)->where(fn (Builder $query) => $query->where('status', '!=', RestockOrder::STATUS_CANCELLED)->orWhere('qty_received', '>', 0))->toBase()->select([
            DB::raw('count(*) as orders'),
            DB::raw("coalesce(sum(case when status = 'cancelled' then qty_received else qty_ordered end), 0) as quantity"),
            DB::raw("coalesce(sum(case when status = 'cancelled' then qty_received else qty_ordered end * unit_price), 0) as amount"),
            DB::raw('coalesce(sum(case when unit_price is null then 1 else 0 end), 0) as unpriced'),
        ])->first();

        return view('orders.history', [
            'orders' => (clone $filteredOrders)
                ->with(['item', 'cancelledBy:id,name', 'receipts'])
                ->latest('order_date')
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'totals' => [
                'orders' => (int) $summary->orders,
                'quantity' => (int) $summary->quantity,
                'amount' => (int) $summary->amount,
                'unpriced' => (int) $summary->unpriced,
                'cancelled' => (clone $filteredOrders)->where('status', RestockOrder::STATUS_CANCELLED)->count(),
            ],
            'selectedStatus' => $selectedStatus,
            'selectedMonth' => $selectedMonth,
            'selectedSupplier' => $selectedSupplier,
            'supplierNames' => RestockOrder::query()
                ->whereNotNull('supplier_name')
                ->where('supplier_name', '!=', '')
                ->distinct()
                ->orderBy('supplier_name')
                ->pluck('supplier_name'),
        ]);
    }

    /**
     * Download the filtered order history as a semicolon-separated CSV that Excel opens directly.
     */
    public function exportHistory(Request $request): StreamedResponse
    {
        ['query' => $orders] = $this->filteredHistory($request);
        $fileName = 'riwayat-order-'.now()->format('Y-m-d').'.csv';
        $statusLabels = [
            RestockOrder::STATUS_ORDERED => 'Sedang Diorder',
            RestockOrder::STATUS_RECEIVED => 'Diterima',
            RestockOrder::STATUS_CANCELLED => 'Dibatalkan',
        ];

        return response()->streamDownload(function () use ($orders, $statusLabels): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal Order', 'Barang', 'Supplier', 'Jumlah', 'Diterima', 'Satuan', 'Harga Satuan', 'Total', 'Status', 'Perkiraan Datang', 'Tanggal Diterima', 'Alasan Batal'], ';');

            $orders->with('item')->latest('order_date')->latest('id')->chunk(500, function ($chunk) use ($out, $statusLabels): void {
                foreach ($chunk as $order) {
                    fputcsv($out, [
                        $order->order_date->format('Y-m-d'),
                        $order->item->name,
                        $order->supplier_name,
                        $order->qty_ordered,
                        $order->qty_received,
                        $order->item->unit,
                        $order->unit_price,
                        $order->totalPrice(),
                        $statusLabels[$order->status] ?? $order->status,
                        $order->expected_date?->format('Y-m-d'),
                        $order->received_at?->format('Y-m-d H:i'),
                        $order->cancel_reason,
                    ], ';');
                }
            });

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Build the order history query from the status, month, and supplier filters.
     *
     * @return array{query: Builder<RestockOrder>, status: string|null, month: string|null, supplier: string|null}
     */
    private function filteredHistory(Request $request): array
    {
        $selectedStatus = in_array($request->query('status'), [RestockOrder::STATUS_ORDERED, RestockOrder::STATUS_RECEIVED, RestockOrder::STATUS_CANCELLED], true)
            ? $request->query('status')
            : null;
        $selectedMonth = is_string($request->query('month')) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $request->query('month'))
            ? $request->query('month')
            : null;
        $selectedSupplier = is_string($request->query('supplier')) && trim($request->query('supplier')) !== ''
            ? trim($request->query('supplier'))
            : null;

        $query = RestockOrder::query()
            ->when($selectedStatus, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($selectedSupplier, fn (Builder $query, string $supplier) => $query->where('supplier_name', $supplier))
            ->when($selectedMonth, function (Builder $query, string $month): void {
                [$year, $monthNumber] = explode('-', $month);
                $query->whereYear('order_date', (int) $year)->whereMonth('order_date', (int) $monthNumber);
            });

        return ['query' => $query, 'status' => $selectedStatus, 'month' => $selectedMonth, 'supplier' => $selectedSupplier];
    }
}
