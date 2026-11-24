<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockOpnameRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    /**
     * Display every item with its system stock so the physical count can be entered.
     */
    public function index(): View
    {
        $items = Item::active()->with('category')->orderBy('name')->get();

        return view('items.stock-opname', [
            'items' => $items,
            'categories' => Category::orderBy('code')->get(),
            'storageLocations' => $items->pluck('storage_location')->filter()->unique()->sort()->values(),
        ]);
    }

    /**
     * Adjust stock to the physical count; only items whose count differs get a movement.
     */
    public function store(StoreStockOpnameRequest $request): RedirectResponse
    {
        $user = $request->user();
        $note = $request->validated('note');
        $counts = collect($request->validated('counts'))
            ->reject(fn (mixed $count): bool => $count === null || $count === '')
            ->map(fn (mixed $count): int => (int) $count);

        $adjustments = DB::transaction(function () use ($counts, $user, $note): array {
            $adjusted = [];

            foreach (Item::whereKey($counts->keys()->all())->lockForUpdate()->orderBy('name')->get() as $item) {
                $physical = $counts[$item->id];
                $systemStock = $item->ready_stock;

                if ($physical === $systemStock) {
                    continue;
                }

                $item->update(['ready_stock' => $physical, 'updated_by' => $user->id]);

                $difference = $physical - $systemStock;
                StockMovement::record(
                    $item,
                    $user,
                    $difference > 0 ? StockMovement::TYPE_IN : StockMovement::TYPE_OUT,
                    abs($difference),
                    $systemStock,
                    $note,
                    source: StockMovement::SOURCE_OPNAME,
                );

                $signed = ($difference > 0 ? '+' : '').$difference;
                ActivityLog::create([
                    'user_id' => $user->id,
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'action' => ActivityLog::ACTION_STOCK_OPNAME,
                    'description' => Str::limit("Opname \"{$item->name}\": sistem {$systemStock}, fisik {$physical} {$item->unit} ({$signed}).".(filled($note) ? " Keterangan: {$note}" : ''), 255, ''),
                    'stock_before' => $systemStock,
                    'stock_after' => $physical,
                ]);

                $adjusted[] = "{$item->name} ({$signed})";
            }

            return $adjusted;
        });

        if ($adjustments === []) {
            return back()->with('status', 'Semua stok fisik sesuai sistem. Tidak ada penyesuaian.');
        }

        return back()->with('status', count($adjustments).' barang disesuaikan: '.Str::limit(implode(', ', $adjustments), 200));
    }
}
