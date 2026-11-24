<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    /**
     * Display every item with its stock and status.
     */
    public function index(): View
    {
        return view('items.index', [
            'items' => Item::with(['category', 'activeRestockOrders'])->orderBy('name')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display the items that still have stock to take out.
     */
    public function stockOut(): View
    {
        return view('items.stock-out', [
            'items' => Item::readyStock()->with('category')->orderBy('name')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display every item so stock that arrived without an order can be added.
     */
    public function stockIn(): View
    {
        return view('items.stock-in', [
            'items' => Item::with('category')->orderBy('name')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Store a new item.
     */
    public function store(StoreItemRequest $request): RedirectResponse
    {
        $item = Item::create([
            ...$request->safe()->only(['category_id', 'name', 'unit', 'ready_stock', 'min_stock']),
            'needs_manual_order' => $request->boolean('needs_manual_order'),
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('status', "Barang \"{$item->name}\" berhasil ditambahkan.");
    }

    /**
     * Update an item's details and stock.
     */
    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $item->update([
            ...$request->safe()->only(['category_id', 'name', 'unit', 'ready_stock', 'min_stock']),
            'needs_manual_order' => $request->boolean('needs_manual_order'),
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('status', "Data barang \"{$item->name}\" berhasil diperbarui.");
    }

    /**
     * Delete an item together with its orders.
     */
    public function destroy(Item $item): RedirectResponse
    {
        $itemName = $item->name;
        $item->delete();

        return back()->with('status', "Barang \"{$itemName}\" berhasil dihapus.");
    }

    /**
     * Toggle the manual "must order" flag of an item.
     */
    public function toggleManualOrder(Request $request, Item $item): RedirectResponse
    {
        $item->update([
            'needs_manual_order' => ! $item->needs_manual_order,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('status', $item->needs_manual_order
            ? "Barang \"{$item->name}\" ditandai Harus Diorder."
            : "Tanda Harus Diorder untuk \"{$item->name}\" dicabut.");
    }
}
