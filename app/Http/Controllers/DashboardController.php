<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the overview: admins get the items to order, management the out-of-stock items, both the active orders; staff go to stock out.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->isStaff()) {
            return redirect()->route('items.stock-out');
        }

        $stats = [
            'items_count' => Item::active()->count(),
            'ready_count' => Item::readyStock()->count(),
            'out_of_stock_count' => Item::outOfStock()->count(),
            'needs_order_count' => Item::needsRestock()->count(),
            'active_orders_count' => RestockOrder::ordered()->count(),
            'active_orders_qty' => (int) RestockOrder::ordered()->sum(DB::raw('qty_ordered - qty_received')),
            'late_orders_count' => RestockOrder::late()->count(),
            'active_orders_value' => (int) RestockOrder::ordered()->sum(DB::raw('(qty_ordered - qty_received) * unit_price')),
        ];

        return view('dashboard', [
            'stats' => $stats,
            'inventoryValuation' => (int) Item::active()->sum(DB::raw('ready_stock * coalesce(default_unit_price, 0)')),
            'outletUsage' => $this->outletUsage(),
            'runningOutItems' => $this->runningOutItems(),
            'expiringBatches' => $this->expiringBatches(),
            'priorityItems' => Item::query()
                ->withDailyUsage()
                ->with('activeRestockOrders')
                ->when(
                    $request->user()->isAdmin(),
                    fn (Builder $query): Builder => $query->needsRestock(),
                    fn (Builder $query): Builder => $query->outOfStock(),
                )
                ->with(['category', 'supplier'])
                ->orderBy('ready_stock')
                ->orderBy('name')
                ->limit(5)
                ->get(),
            'stockFlow' => $this->stockFlow(),
            'recentOrders' => RestockOrder::ordered()
                ->with('item.category')
                ->orderByRaw('case when expected_date is not null and expected_date < ? then 0 else 1 end', [today()->toDateString()])
                ->latest('order_date')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Items with stock that, at the current pace of use, will be gone within a week.
     *
     * @return Collection<int, Item>
     */
    private function runningOutItems(): Collection
    {
        return Item::active()
            ->readyStock()
            ->withDailyUsage()
            ->with('activeRestockOrders')
            ->get()
            ->filter(fn (Item $item): bool => $item->daysUntilEmpty() !== null && $item->daysUntilEmpty() <= 7)
            ->sortBy(fn (Item $item): int => $item->daysUntilEmpty())
            ->take(5)
            ->values();
    }

    /**
     * Earliest expiring batch per item that is due within a week or already past, for items still in stock.
     *
     * @return Collection<int, StockMovement>
     */
    private function expiringBatches(): Collection
    {
        return StockMovement::counted()
            ->where('type', StockMovement::TYPE_IN)
            ->whereNotNull('expires_at')
            ->whereNull('expiry_cleared_at')
            ->whereDate('expires_at', '<=', today()->addDays(7))
            ->where('created_at', '>=', now()->subDays(180))
            ->whereHas('item', fn (Builder $query) => $query->active()->where('ready_stock', '>', 0))
            ->with('item')
            ->orderBy('expires_at')
            ->get()
            ->unique('item_id')
            ->take(5)
            ->values();
    }

    /**
     * Sum the stock moved in and out per day over the last seven days, today included.
     *
     * @return Collection<int, array{date: Carbon, in: int, out: int}>
     */
    private function stockFlow(): Collection
    {
        $firstDay = today()->subDays(6);
        $movementsByDay = StockMovement::counted()
            ->where('created_at', '>=', $firstDay)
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

    /**
     * Breakdown of outlet consumption over the usage window, grouped by note/destination outlet.
     *
     * @return Collection<int, array{outlet: string, quantity: int, count: int}>
     */
    private function outletUsage(): Collection
    {
        return StockMovement::counted()
            ->where('type', StockMovement::TYPE_OUT)
            ->where('source', StockMovement::SOURCE_MANUAL)
            ->whereNotNull('note')
            ->where('note', '!=', '')
            ->where('created_at', '>=', now()->subDays(Item::USAGE_WINDOW_DAYS))
            ->select([
                'note as outlet',
                DB::raw('sum(quantity) as total_qty'),
                DB::raw('count(*) as total_tx'),
            ])
            ->groupBy('note')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'outlet' => (string) $row->outlet,
                'quantity' => (int) $row->total_qty,
                'count' => (int) $row->total_tx,
            ]);
    }
}
