<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\RestockOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Display items that must be ordered.
     */
    public function needsOrder(): View
    {
        return view('orders.needs-order', [
            'items' => Item::needsRestock()->with('category')->orderBy('ready_stock')->orderBy('name')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display orders that have not arrived yet.
     */
    public function active(): View
    {
        return view('orders.active', [
            'orders' => RestockOrder::ordered()->with('item.category')->latest('order_date')->latest('id')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display items that ran out of stock and whether they are already on order.
     */
    public function outOfStock(): View
    {
        return view('orders.out-of-stock', [
            'items' => Item::outOfStock()->with(['category', 'activeRestockOrders'])->orderBy('name')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display every order with its price and the totals of the filtered orders.
     */
    public function history(Request $request): View
    {
        $selectedStatus = in_array($request->query('status'), [RestockOrder::STATUS_ORDERED, RestockOrder::STATUS_RECEIVED], true)
            ? $request->query('status')
            : null;
        $selectedMonth = is_string($request->query('month')) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $request->query('month'))
            ? $request->query('month')
            : null;

        $filteredOrders = RestockOrder::query()
            ->when($selectedStatus, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($selectedMonth, function (Builder $query, string $month): void {
                [$year, $monthNumber] = explode('-', $month);
                $query->whereYear('order_date', (int) $year)->whereMonth('order_date', (int) $monthNumber);
            });

        $summary = (clone $filteredOrders)->toBase()->select([
            DB::raw('count(*) as orders'),
            DB::raw('coalesce(sum(qty_ordered), 0) as quantity'),
            DB::raw('coalesce(sum(qty_ordered * unit_price), 0) as amount'),
        ])->first();

        return view('orders.history', [
            'orders' => $filteredOrders->with('item')->latest('order_date')->latest('id')->paginate(25)->withQueryString(),
            'totals' => [
                'orders' => (int) $summary->orders,
                'quantity' => (int) $summary->quantity,
                'amount' => (int) $summary->amount,
            ],
            'selectedStatus' => $selectedStatus,
            'selectedMonth' => $selectedMonth,
        ]);
    }
}
