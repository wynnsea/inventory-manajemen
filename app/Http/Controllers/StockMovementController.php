<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResolveStockMovementRequest;
use App\Http\Requests\StoreStockMovementRequest;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockMovementController extends Controller
{
    /**
     * Display the stock in/out history; staff only ever see their own movements.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        ['query' => $movements, 'type' => $selectedType, 'source' => $selectedSource, 'userId' => $selectedUserId] = $this->filteredMovements($request);

        $wasteMovements = StockMovement::counted()
            ->where('source', StockMovement::SOURCE_WASTE)
            ->when($user->isStaff(), fn (Builder $q) => $q->where('user_id', $user->id))
            ->with('item:id,default_unit_price')
            ->get();

        $wasteSummary = [
            'count' => $wasteMovements->count(),
            'quantity' => (int) $wasteMovements->sum('quantity'),
            'value' => (int) $wasteMovements->sum(fn (StockMovement $m): int => $m->quantity * ($m->unit_price ?? $m->item?->default_unit_price ?? 0)),
        ];

        return view('stock-movements.index', [
            'movements' => $movements
                ->with('voidedBy:id,name')
                ->withSum(['returns as returned_total' => fn (Builder $query) => $query->whereNull('voided_at')], 'quantity')
                ->paginate(25)
                ->withQueryString(),
            'people' => $user->isStaff()
                ? collect()
                : User::whereHas('stockMovements')->orderBy('name')->get(['id', 'name']),
            'selectedType' => $selectedType,
            'selectedSource' => $selectedSource,
            'selectedUserId' => $user->isStaff() ? null : $selectedUserId,
            'showsPerson' => ! $user->isStaff(),
            'wasteSummary' => $wasteSummary,
        ]);
    }

    /**
     * Download the filtered stock history as a semicolon-separated CSV that Excel opens directly.
     */
    public function export(Request $request): StreamedResponse
    {
        ['query' => $movements] = $this->filteredMovements($request);
        $fileName = 'riwayat-stok-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($movements): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Waktu', 'Barang', 'Jenis', 'Asal', 'Jumlah', 'Satuan', 'Stok Sebelum', 'Stok Sesudah', 'Oleh', 'Keterangan', 'Kedaluwarsa', 'Status'], ';');

            $movements->chunk(500, function ($chunk) use ($out): void {
                foreach ($chunk as $movement) {
                    fputcsv($out, [
                        $movement->created_at?->format('Y-m-d H:i'),
                        $movement->item_name,
                        $movement->isIn() ? 'Masuk' : 'Keluar',
                        $movement->sourceLabel(),
                        $movement->quantity,
                        $movement->unit,
                        $movement->stock_before,
                        $movement->stock_after,
                        $movement->user_name,
                        $movement->note,
                        $movement->expires_at?->format('Y-m-d'),
                        $movement->isVoided() ? 'Dibatalkan' : 'Berlaku',
                    ], ';');
                }
            });

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Build the history query from the request filters; staff only ever see their own rows.
     *
     * @return array{query: Builder<StockMovement>, type: string|null, source: string|null, userId: int|null}
     */
    private function filteredMovements(Request $request): array
    {
        $user = $request->user();
        $selectedType = in_array($request->query('type'), [StockMovement::TYPE_IN, StockMovement::TYPE_OUT], true)
            ? $request->query('type')
            : null;
        $validSources = [
            StockMovement::SOURCE_MANUAL,
            StockMovement::SOURCE_ORDER,
            StockMovement::SOURCE_RETURN,
            StockMovement::SOURCE_OPNAME,
            StockMovement::SOURCE_INITIAL,
            StockMovement::SOURCE_WASTE,
        ];
        $selectedSource = in_array($request->query('source'), $validSources, true)
            ? (string) $request->query('source')
            : null;
        $selectedUserId = $user->isStaff() ? $user->id : ($request->integer('user') ?: null);

        $query = StockMovement::query()
            ->when($selectedType, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($selectedSource, fn (Builder $query, string $source) => $query->where('source', $source))
            ->when($selectedUserId, fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            ->latest('created_at')
            ->latest('id');

        return ['query' => $query, 'type' => $selectedType, 'source' => $selectedSource, 'userId' => $selectedUserId];
    }

    /**
     * Take stock out of an item, capped at the remaining stock.
     */
    public function storeOut(StoreStockMovementRequest $request, Item $item): RedirectResponse
    {
        if ($item->isArchived()) {
            return back()->withErrors(['quantity' => "\"{$item->name}\" sudah nonaktif. Aktifkan dulu di Data Barang."]);
        }

        $user = $request->user();
        $quantity = (int) $request->validated('quantity');
        $note = $request->validated('note');
        $isWaste = $request->validated('reason') === 'waste';

        $takenItem = DB::transaction(function () use ($item, $user, $quantity, $note, $isWaste): ?Item {
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $stockBefore = $lockedItem->ready_stock;

            if ($quantity > $stockBefore) {
                return null;
            }

            $lockedItem->update([
                'ready_stock' => $stockBefore - $quantity,
                'updated_by' => $user->id,
            ]);

            StockMovement::record(
                $lockedItem,
                $user,
                StockMovement::TYPE_OUT,
                $quantity,
                $stockBefore,
                $note,
                source: $isWaste ? StockMovement::SOURCE_WASTE : StockMovement::SOURCE_MANUAL,
            );

            $this->logActivity(
                $lockedItem,
                $user,
                $isWaste ? ActivityLog::ACTION_WASTE_STOCK : ActivityLog::ACTION_TAKE_STOCK,
                $isWaste
                    ? "Mencatat {$quantity} {$lockedItem->unit} \"{$lockedItem->name}\" rusak/kedaluwarsa. Stok berkurang dari {$stockBefore} menjadi {$lockedItem->ready_stock} {$lockedItem->unit}."
                    : "Mengambil {$quantity} {$lockedItem->unit} \"{$lockedItem->name}\". Stok berkurang dari {$stockBefore} menjadi {$lockedItem->ready_stock} {$lockedItem->unit}.",
                $note,
                $stockBefore,
            );

            return $lockedItem;
        });

        if ($takenItem === null) {
            return back()->withErrors([
                'quantity' => "Stok \"{$item->name}\" tidak cukup untuk diambil {$quantity} {$item->unit}.",
            ]);
        }

        $verb = $isWaste ? 'dicatat rusak/kedaluwarsa' : 'diambil';

        return back()->with('status', "{$quantity} {$takenItem->unit} \"{$takenItem->name}\" {$verb}. Sisa stok {$takenItem->ready_stock} {$takenItem->unit}.");
    }

    /**
     * Add stock that arrived without a restock order (returns, direct purchases, stock counts).
     */
    public function storeIn(StoreStockMovementRequest $request, Item $item): RedirectResponse
    {
        if ($item->isArchived()) {
            return back()->withErrors(['quantity' => "\"{$item->name}\" sudah nonaktif. Aktifkan dulu di Data Barang."]);
        }

        $user = $request->user();
        $quantity = (int) $request->validated('quantity');
        $note = $request->validated('note');
        $expiresAt = $request->validated('expires_at');
        $unitPrice = $request->validated('unit_price');

        $addedItem = DB::transaction(function () use ($item, $user, $quantity, $note, $expiresAt, $unitPrice): Item {
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $stockBefore = $lockedItem->ready_stock;

            $lockedItem->update(array_filter([
                'ready_stock' => $stockBefore + $quantity,
                'updated_by' => $user->id,
                'default_unit_price' => $unitPrice !== null ? (int) $unitPrice : null,
            ], fn (mixed $value): bool => $value !== null));

            StockMovement::record($lockedItem, $user, StockMovement::TYPE_IN, $quantity, $stockBefore, $note)
                ->update(['expires_at' => $expiresAt, 'unit_price' => $unitPrice !== null ? (int) $unitPrice : null]);

            $this->logActivity(
                $lockedItem,
                $user,
                ActivityLog::ACTION_STOCK_IN,
                "Menambah {$quantity} {$lockedItem->unit} \"{$lockedItem->name}\" (stok masuk). Stok bertambah dari {$stockBefore} menjadi {$lockedItem->ready_stock} {$lockedItem->unit}.",
                $note,
                $stockBefore,
            );

            return $lockedItem;
        });

        return back()->with('status', "{$quantity} {$addedItem->unit} \"{$addedItem->name}\" ditambahkan. Stok sekarang {$addedItem->ready_stock} {$addedItem->unit}.");
    }

    /**
     * Correct a stock movement: void it as a mistake, or record goods brought back after taking them.
     */
    public function resolve(ResolveStockMovementRequest $request, StockMovement $stockMovement): RedirectResponse
    {
        $user = $request->user();
        $resolution = $request->validated('resolution');
        $note = $request->validated('note');
        $returnedQuantity = (int) $request->validated('returned_quantity');

        $result = DB::transaction(function () use ($stockMovement, $user, $resolution, $note, $returnedQuantity): array {
            $movement = StockMovement::whereKey($stockMovement->id)->lockForUpdate()->firstOrFail();

            if ($movement->isVoided()) {
                return ['field' => 'movement', 'error' => 'Catatan stok ini sudah dibatalkan sebelumnya.'];
            }

            if ($movement->restock_order_id !== null) {
                return ['field' => 'movement', 'error' => 'Barang masuk dari order dibatalkan lewat Riwayat Order (Batalkan penerimaan).'];
            }

            $item = $movement->item_id ? Item::whereKey($movement->item_id)->lockForUpdate()->first() : null;

            if ($item === null) {
                return ['field' => 'movement', 'error' => 'Barangnya sudah dihapus, jadi stoknya tidak bisa dikoreksi.'];
            }

            $alreadyReturned = (int) $movement->returns()->whereNull('voided_at')->sum('quantity');

            if ($resolution === 'returned') {
                $returnable = $movement->quantity - $alreadyReturned;

                if ($returnedQuantity > $returnable) {
                    return ['field' => 'returned_quantity', 'error' => "Maksimal yang bisa dikembalikan {$returnable} {$movement->unit}."];
                }

                $stockBefore = $item->ready_stock;
                $item->update(['ready_stock' => $stockBefore + $returnedQuantity, 'updated_by' => $user->id]);

                $returnNote = Str::limit('Pengembalian'.(filled($note) ? ": {$note}" : " dari pengambilan {$movement->created_at->translatedFormat('d M H:i')}"), 100, '');
                StockMovement::record($item, $user, StockMovement::TYPE_IN, $returnedQuantity, $stockBefore, $returnNote, source: StockMovement::SOURCE_RETURN)
                    ->update(['returned_from_id' => $movement->id]);

                $this->logActivity($item, $user, ActivityLog::ACTION_RETURN_STOCK, "Mengembalikan {$returnedQuantity} {$item->unit} \"{$item->name}\" ke stok.", $note, $stockBefore);

                return ['message' => "{$returnedQuantity} {$item->unit} \"{$item->name}\" dikembalikan ke stok. Stok sekarang {$item->ready_stock} {$item->unit}."];
            }

            if ($alreadyReturned > 0) {
                return ['field' => 'movement', 'error' => 'Sudah ada pengembalian untuk pengambilan ini. Batalkan pengembaliannya dulu kalau memang salah input.'];
            }

            if ($movement->isIn() && $item->ready_stock < $movement->quantity) {
                return ['field' => 'movement', 'error' => "Stok \"{$item->name}\" tinggal {$item->ready_stock} {$item->unit}, sudah terpakai sebagian, jadi stok masuk ini tidak bisa dibatalkan."];
            }

            $stockBefore = $item->ready_stock;
            $item->update([
                'ready_stock' => $movement->isIn() ? $stockBefore - $movement->quantity : $stockBefore + $movement->quantity,
                'updated_by' => $user->id,
            ]);

            $movement->update([
                'voided_at' => now(),
                'voided_by' => $user->id,
                'void_reason' => filled($note) ? $note : 'Salah input',
            ]);

            $direction = $movement->isIn() ? 'stok masuk' : 'pengambilan';
            $this->logActivity($item, $user, ActivityLog::ACTION_VOID_MOVEMENT, "Membatalkan {$direction} salah input {$movement->quantity} {$item->unit} \"{$item->name}\".", $note, $stockBefore);

            return ['message' => "Catatan {$direction} \"{$item->name}\" dibatalkan. Stok sekarang {$item->ready_stock} {$item->unit}."];
        });

        if (isset($result['error'])) {
            return back()->withErrors([$result['field'] => $result['error']]);
        }

        return back()->with('status', $result['message']);
    }

    /**
     * Mark an expiring stock-in batch as already consumed/cleared so it no longer triggers expiry alerts.
     */
    public function clearExpiry(Request $request, StockMovement $stockMovement): RedirectResponse
    {
        if (! $stockMovement->isIn() || $stockMovement->expires_at === null) {
            return back()->withErrors(['batch' => 'Catatan stok ini bukan batch kedaluwarsa yang aktif.']);
        }

        if ($stockMovement->expiry_cleared_at !== null) {
            return back()->with('status', "Batch \"{$stockMovement->item_name}\" sudah ditandai selesai sebelumnya.");
        }

        $user = $request->user();

        $stockMovement->update([
            'expiry_cleared_at' => now(),
            'expiry_cleared_by' => $user->id,
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $stockMovement->item_id,
            'item_name' => $stockMovement->item_name,
            'action' => ActivityLog::ACTION_CLEAR_EXPIRY,
            'description' => Str::limit("Menandai batch \"{$stockMovement->item_name}\" (masuk {$stockMovement->created_at?->translatedFormat('d M Y')}, kedaluwarsa {$stockMovement->expires_at->translatedFormat('d M Y')}) sudah habis terpakai/dibersihkan.", 255, ''),
            'stock_before' => $stockMovement->item?->ready_stock,
            'stock_after' => $stockMovement->item?->ready_stock,
        ]);

        return back()->with('status', "Batch \"{$stockMovement->item_name}\" ditandai sudah habis terpakai.");
    }

    /**
     * Stream the proof photo attached to a delivery.
     */
    public function receiptPhoto(StockMovement $stockMovement): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($stockMovement->receipt_photo_path && $disk->exists($stockMovement->receipt_photo_path), 404);

        return $disk->response($stockMovement->receipt_photo_path);
    }

    /**
     * Write the matching Track Record entry, keeping the description within its column length.
     */
    private function logActivity(Item $item, User $user, string $action, string $description, ?string $note, int $stockBefore): void
    {
        if (filled($note)) {
            $description .= " Keterangan: {$note}";
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'action' => $action,
            'description' => Str::limit($description, 255, ''),
            'stock_before' => $stockBefore,
            'stock_after' => $item->ready_stock,
        ]);
    }
}
