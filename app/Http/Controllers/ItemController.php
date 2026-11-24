<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemController extends Controller
{
    /**
     * Display the master inventory table.
     */
    public function index(Request $request): View
    {
        $showArchived = $request->boolean('archived');
        $sort = in_array($request->query('sort'), ['name', 'stock_asc', 'stock_desc', 'value_desc', 'forecast_asc'], true)
            ? (string) $request->query('sort')
            : 'name';

        $items = Item::query()
            ->when($showArchived, fn ($query) => $query->archived(), fn ($query) => $query->active())
            ->withDailyUsage()
            ->with(['category', 'supplier', 'activeRestockOrders'])
            ->orderBy('name')
            ->get();

        $items = match ($sort) {
            'stock_asc' => $items->sortBy('ready_stock')->values(),
            'stock_desc' => $items->sortByDesc('ready_stock')->values(),
            'value_desc' => $items->sortByDesc(fn (Item $i): int => $i->ready_stock * ($i->default_unit_price ?? 0))->values(),
            'forecast_asc' => $items->sortBy(fn (Item $i): int => $i->daysUntilEmpty() ?? 99999)->values(),
            default => $items,
        };

        $totalAssetValue = (int) $items->sum(fn (Item $i): int => $i->ready_stock * ($i->default_unit_price ?? 0));
        $passiveItems = $items->filter(fn (Item $i): bool => $i->isPassive());
        $passiveCount = $passiveItems->count();
        $passiveAssetValue = (int) $passiveItems->sum(fn (Item $i): int => $i->ready_stock * ($i->default_unit_price ?? 0));
        $storageLocations = $items->pluck('storage_location')->filter()->unique()->sort()->values();

        return view('items.index', [
            'showArchived' => $showArchived,
            'archivedCount' => Item::archived()->count(),
            'selectedSort' => $sort,
            'totalAssetValue' => $totalAssetValue,
            'passiveCount' => $passiveCount,
            'passiveAssetValue' => $passiveAssetValue,
            'storageLocations' => $storageLocations,
            'items' => $items,
            'suppliers' => Supplier::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Download the active master inventory as a semicolon-separated CSV that Excel opens directly.
     */
    public function export(Request $request): StreamedResponse
    {
        $showArchived = $request->boolean('archived');
        $fileName = 'data-barang-'.now()->format('Y-m-d').'.csv';

        $items = Item::query()
            ->when($showArchived, fn ($query) => $query->archived(), fn ($query) => $query->active())
            ->withDailyUsage()
            ->with(['category', 'supplier', 'activeRestockOrders'])
            ->orderBy('name')
            ->get();

        return response()->streamDownload(function () use ($items): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode SKU', 'Nama Barang', 'Kategori', 'Supplier', 'Lokasi Simpan', 'Stok Saat Ini', 'Min. Stok', 'Satuan', 'Harga Satuan', 'Nilai Total Aset', 'Pemakaian/Hari', 'Estimasi Habis', 'Status'], ';');

            foreach ($items as $item) {
                $unitPrice = $item->default_unit_price;
                $assetValue = $unitPrice !== null ? $item->ready_stock * $unitPrice : null;
                $status = match (true) {
                    $item->isArchived() => 'Nonaktif',
                    $item->hasActiveOrder() => 'Sedang Diorder (+'.$item->activeOrderQty().')',
                    $item->isOutOfStock() => 'Stok Habis',
                    $item->needsOrder() => 'Harus Diorder',
                    default => 'Ready Stock',
                };

                fputcsv($out, [
                    $item->sku,
                    $item->name,
                    $item->category?->name,
                    $item->supplier?->name,
                    $item->storage_location,
                    $item->ready_stock,
                    $item->min_stock,
                    $item->unit,
                    $unitPrice,
                    $assetValue,
                    $item->usageLabel(),
                    $item->forecastLabel(),
                    $status,
                ], ';');
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Display the detailed stock card (Kartu Stok Barang) for a single item.
     */
    public function show(Item $item): View
    {
        $detailedItem = Item::withDailyUsage()
            ->with(['category', 'supplier', 'updatedBy', 'activeRestockOrders'])
            ->findOrFail($item->id);

        return view('items.show', [
            'item' => $detailedItem,
            'movements' => StockMovement::where('item_id', $item->id)
                ->with('voidedBy:id,name')
                ->latest('created_at')
                ->latest('id')
                ->limit(25)
                ->get(),
            'orders' => $item->restockOrders()
                ->with(['orderedBy:id,name', 'receivedBy:id,name', 'cancelledBy:id,name'])
                ->latest('order_date')
                ->latest('id')
                ->limit(15)
                ->get(),
            'expiringBatches' => StockMovement::counted()
                ->where('item_id', $item->id)
                ->where('type', StockMovement::TYPE_IN)
                ->whereNotNull('expires_at')
                ->whereNull('expiry_cleared_at')
                ->orderBy('expires_at')
                ->get(),
        ]);
    }

    /**
     * Display the items that still have stock to take out.
     */
    public function stockOut(): View
    {
        return view('items.stock-out', [
            'items' => Item::readyStock()->withDailyUsage()->with('category')->orderBy('name')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Display every item so stock that arrived without an order can be added.
     */
    public function stockIn(): View
    {
        return view('items.stock-in', [
            'items' => Item::active()->with('category')->orderBy('name')->get(),
            'categories' => Category::orderBy('code')->get(),
        ]);
    }

    /**
     * Store a newly created item in storage.
     */
    public function store(StoreItemRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->safe()->only(['sku', 'category_id', 'supplier_id', 'name', 'unit', 'ready_stock', 'min_stock', 'default_unit_price', 'storage_location', 'notes']);
        $validated['needs_manual_order'] = $request->boolean('needs_manual_order');
        $validated['updated_by'] = $user->id;

        $item = Item::create($validated);

        if ($item->ready_stock > 0) {
            StockMovement::record($item, $user, StockMovement::TYPE_IN, $item->ready_stock, 0, 'Stok awal saat barang dibuat', source: StockMovement::SOURCE_INITIAL);
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'action' => ActivityLog::ACTION_CREATE_ITEM,
            'description' => "Menambahkan barang baru \"{$item->name}\" dengan stok awal {$item->ready_stock} {$item->unit} (Min: {$item->min_stock} {$item->unit}).",
            'stock_before' => 0,
            'stock_after' => $item->ready_stock,
        ]);

        return back()->with('status', "Barang \"{$item->name}\" berhasil ditambahkan oleh {$user->name}.");
    }

    /**
     * Update the specified item in storage.
     */
    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->safe()->only(['sku', 'category_id', 'supplier_id', 'name', 'unit', 'min_stock', 'default_unit_price', 'storage_location', 'notes']);
        $validated['needs_manual_order'] = $request->boolean('needs_manual_order');
        $validated['updated_by'] = $user->id;

        $item->fill($validated);
        $item->save();
        $item->touch();

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'action' => ActivityLog::ACTION_UPDATE_ITEM,
            'description' => "Memperbarui detail barang \"{$item->name}\" (Min: {$item->min_stock} {$item->unit}).",
            'stock_before' => $item->ready_stock,
            'stock_after' => $item->ready_stock,
        ]);

        return back()->with('status', "Data barang \"{$item->name}\" berhasil diperbarui oleh {$user->name}.");
    }

    /**
     * Archive an item so it leaves every list and count while its history stays intact.
     */
    public function archive(Request $request, Item $item): RedirectResponse
    {
        $user = $request->user();

        if ($item->activeRestockOrders()->exists()) {
            return back()->withErrors(['item' => "\"{$item->name}\" masih punya order aktif. Konfirmasi atau batalkan order itu dulu."]);
        }

        if ($item->isArchived()) {
            return back()->with('status', "Barang \"{$item->name}\" sudah nonaktif.");
        }

        $item->update(['archived_at' => now(), 'needs_manual_order' => false, 'updated_by' => $user->id]);

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'action' => ActivityLog::ACTION_ARCHIVE_ITEM,
            'description' => "Menonaktifkan barang \"{$item->name}\" (stok terakhir {$item->ready_stock} {$item->unit}).",
            'stock_before' => $item->ready_stock,
            'stock_after' => $item->ready_stock,
        ]);

        return back()->with('status', "Barang \"{$item->name}\" dinonaktifkan. Riwayatnya tetap tersimpan.");
    }

    /**
     * Put an archived item back into use.
     */
    public function restore(Request $request, Item $item): RedirectResponse
    {
        $user = $request->user();

        if (! $item->isArchived()) {
            return back()->with('status', "Barang \"{$item->name}\" sudah aktif.");
        }

        $item->update(['archived_at' => null, 'updated_by' => $user->id]);

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'action' => ActivityLog::ACTION_RESTORE_ITEM,
            'description' => "Mengaktifkan kembali barang \"{$item->name}\".",
            'stock_before' => $item->ready_stock,
            'stock_after' => $item->ready_stock,
        ]);

        return redirect()->route('items.index')->with('status', "Barang \"{$item->name}\" aktif kembali.");
    }

    /**
     * Toggle the manual order flag on the specified item.
     */
    public function toggleManualOrder(Request $request, Item $item): RedirectResponse
    {
        $user = $request->user();
        $newState = ! $item->needs_manual_order;

        $item->update([
            'needs_manual_order' => $newState,
            'updated_by' => $user->id,
        ]);
        $item->touch();

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'action' => ActivityLog::ACTION_FLAG_ORDER,
            'description' => $newState
                ? "Menandai barang \"{$item->name}\" sebagai Harus Diorder secara manual."
                : "Mencabut tanda order manual pada barang \"{$item->name}\".",
            'stock_before' => $item->ready_stock,
            'stock_after' => $item->ready_stock,
        ]);

        $message = $newState
            ? "Barang \"{$item->name}\" ditandai Harus Diorder oleh {$user->name}."
            : "Tanda order manual untuk \"{$item->name}\" dicabut oleh {$user->name}.";

        return back()->with('status', $message);
    }
}
