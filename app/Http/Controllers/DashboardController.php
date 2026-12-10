<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the overview: admins see what to order, management sees what ran out; both see active orders.
     */
    public function index(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();

        return view('dashboard', [
            'stats' => [
                'items_count' => Item::count(),
                'ready_count' => Item::readyStock()->count(),
                'out_of_stock_count' => Item::outOfStock()->count(),
                'needs_order_count' => Item::needsRestock()->count(),
                'active_orders_count' => RestockOrder::ordered()->count(),
                'active_orders_qty' => (int) RestockOrder::ordered()->sum('qty_ordered'),
                'active_orders_value' => (int) RestockOrder::ordered()->sum(DB::raw('qty_ordered * unit_price')),
            ],
            'stockFlow' => $this->stockFlow(),
            'stockHealth' => $this->stockHealth(),
            'priorityItems' => ($isAdmin ? Item::needsRestock() : Item::outOfStock())
                ->with('category')
                ->orderBy('ready_stock')
                ->orderBy('name')
                ->limit(5)
                ->get(),
            'recentOrders' => RestockOrder::ordered()
                ->with('item')
                ->latest('order_date')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Split every item into one stock condition: safe (above minimum), low (at or below minimum) or empty.
     *
     * @return array{safe: int, low: int, empty: int}
     */
    private function stockHealth(): array
    {
        return [
            'safe' => Item::whereColumn('ready_stock', '>', 'min_stock')->where('ready_stock', '>', 0)->count(),
            'low' => Item::whereColumn('ready_stock', '<=', 'min_stock')->where('ready_stock', '>', 0)->count(),
            'empty' => Item::outOfStock()->count(),
        ];
    }

    /**
     * Sum the stock moved in and out per day over the last seven days, today included.
     *
     * @return Collection<int, array{date: Carbon, in: int, out: int}>
     */
    private function stockFlow(): Collection
    {
        $firstDay = today()->subDays(6);
        $movementsByDay = StockMovement::where('created_at', '>=', $firstDay)
            ->get(['type', 'quantity', 'created_at'])
            ->groupBy(fn (StockMovement $movement): string => $movement->created_at->toDateString());

        return collect(range(0, 6))->map(function (int $offset) use ($firstDay, $movementsByDay): array {
            $date = $firstDay->copy()->addDays($offset);
            $dayMovements = $movementsByDay->get($date->toDateString(), collect());

            return [
                'date' => $date,
                'in' => (int) $dayMovements->where('type', StockMovement::TYPE_IN)->sum('quantity'),
                'out' => (int) $dayMovements->where('type', StockMovement::TYPE_OUT)->sum('quantity'),
            ];
        });
    }
}
