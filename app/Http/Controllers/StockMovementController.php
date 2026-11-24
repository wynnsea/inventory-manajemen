<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockMovementRequest;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class StockMovementController extends Controller
{
    /**
     * Take stock out of an item, never more than what is left.
     */
    public function storeOut(StoreStockMovementRequest $request, Item $item): RedirectResponse
    {
        $user = $request->user();
        $quantity = (int) $request->validated('quantity');
        $note = $request->validated('note');

        $takenItem = DB::transaction(function () use ($item, $user, $quantity, $note): ?Item {
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $stockBefore = $lockedItem->ready_stock;

            if ($quantity > $stockBefore) {
                return null;
            }

            $lockedItem->update(['ready_stock' => $stockBefore - $quantity, 'updated_by' => $user->id]);
            StockMovement::record($lockedItem, $user, StockMovement::TYPE_OUT, $quantity, $stockBefore, $note);

            return $lockedItem;
        });

        if ($takenItem === null) {
            return back()->withErrors(['quantity' => "Stok \"{$item->name}\" tidak cukup untuk diambil {$quantity} {$item->unit}."]);
        }

        return back()->with('status', "{$quantity} {$takenItem->unit} \"{$takenItem->name}\" diambil. Sisa stok {$takenItem->ready_stock} {$takenItem->unit}.");
    }

    /**
     * Add stock that arrived without an order (returns, direct purchases).
     */
    public function storeIn(StoreStockMovementRequest $request, Item $item): RedirectResponse
    {
        $user = $request->user();
        $quantity = (int) $request->validated('quantity');
        $note = $request->validated('note');

        $addedItem = DB::transaction(function () use ($item, $user, $quantity, $note): Item {
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $stockBefore = $lockedItem->ready_stock;

            $lockedItem->update(['ready_stock' => $stockBefore + $quantity, 'updated_by' => $user->id]);
            StockMovement::record($lockedItem, $user, StockMovement::TYPE_IN, $quantity, $stockBefore, $note);

            return $lockedItem;
        });

        return back()->with('status', "{$quantity} {$addedItem->unit} \"{$addedItem->name}\" ditambahkan. Stok sekarang {$addedItem->ready_stock} {$addedItem->unit}.");
    }
}
