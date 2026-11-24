<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelRestockOrderRequest;
use App\Http\Requests\ReceiveRestockOrderRequest;
use App\Http\Requests\RevertReceiptRequest;
use App\Http\Requests\StoreRestockOrderRequest;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RestockOrderController extends Controller
{
    /**
     * Store a newly created restock order for an item.
     */
    public function store(StoreRestockOrderRequest $request, ?Item $item = null): RedirectResponse
    {
        $user = $request->user();
        $targetItem = $item ?? Item::findOrFail($request->validated('item_id'));
        $qtyOrdered = (int) $request->validated('qty_ordered');
        $unitPrice = (int) $request->validated('unit_price');
        $orderDate = $request->validated('order_date');
        $expectedDate = $request->validated('expected_date');

        if ($targetItem->isArchived()) {
            return back()->withErrors(['qty_ordered' => "\"{$targetItem->name}\" sudah nonaktif dan tidak bisa diorder."]);
        }

        if ($targetItem->activeRestockOrders()->exists()) {
            return back()->withErrors([
                'qty_ordered' => "\"{$targetItem->name}\" masih punya order aktif. Konfirmasi atau batalkan order itu dulu.",
            ]);
        }

        $targetItem->loadMissing('supplier');

        $targetItem->restockOrders()->create([
            'supplier_name' => $targetItem->supplier?->name,
            'qty_ordered' => $qtyOrdered,
            'unit_price' => $unitPrice,
            'order_date' => $orderDate,
            'expected_date' => $expectedDate,
            'status' => RestockOrder::STATUS_ORDERED,
            'ordered_by' => $user->id,
        ]);

        $targetItem->update([
            'updated_by' => $user->id,
            'default_unit_price' => $unitPrice,
        ]);
        $targetItem->touch();

        $formattedDate = Carbon::parse($orderDate)->translatedFormat('d M Y');

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $targetItem->id,
            'item_name' => $targetItem->name,
            'action' => ActivityLog::ACTION_CREATE_ORDER,
            'description' => "Membuat order restock \"{$targetItem->name}\" sebanyak +{$qtyOrdered} {$targetItem->unit} @ ".RestockOrder::formatRupiah($unitPrice).' = '.RestockOrder::formatRupiah($qtyOrdered * $unitPrice)." (Tanggal order: {$formattedDate}).",
            'stock_before' => $targetItem->ready_stock,
            'stock_after' => $targetItem->ready_stock,
        ]);

        return back()->with('status', "Order restock untuk \"{$targetItem->name}\" berhasil dibuat oleh {$user->name}.");
    }

    /**
     * Create restock orders in bulk for multiple items needing restock (e.g. grouped by supplier).
     */
    public function storeBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:items,id'],
            'order_date' => ['nullable', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
        ], [
            'item_ids.required' => 'Pilih minimal satu barang untuk diorder.',
            'item_ids.min' => 'Pilih minimal satu barang untuk diorder.',
        ]);

        $user = $request->user();
        $orderDate = $validated['order_date'] ?? today()->toDateString();
        $expectedDate = $validated['expected_date'] ?? now()->addDays(3)->toDateString();
        $formattedDate = Carbon::parse($orderDate)->translatedFormat('d M Y');

        $items = Item::active()
            ->withDailyUsage()
            ->with(['supplier', 'activeRestockOrders'])
            ->whereIn('id', $validated['item_ids'])
            ->get();

        $createdNames = [];

        foreach ($items as $item) {
            if ($item->hasActiveOrder()) {
                continue;
            }

            $qtyOrdered = $item->recommendedOrderQty();
            $unitPrice = (int) ($item->default_unit_price ?? 0);

            $item->restockOrders()->create([
                'supplier_name' => $item->supplier?->name,
                'qty_ordered' => $qtyOrdered,
                'unit_price' => $unitPrice,
                'order_date' => $orderDate,
                'expected_date' => $expectedDate,
                'status' => RestockOrder::STATUS_ORDERED,
                'ordered_by' => $user->id,
            ]);

            $item->update(['updated_by' => $user->id]);
            $item->touch();

            ActivityLog::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'item_name' => $item->name,
                'action' => ActivityLog::ACTION_CREATE_ORDER,
                'description' => "Membuat order restock massal \"{$item->name}\" sebanyak +{$qtyOrdered} {$item->unit} @ ".RestockOrder::formatRupiah($unitPrice).' = '.RestockOrder::formatRupiah($qtyOrdered * $unitPrice)." (Tanggal order: {$formattedDate}).",
                'stock_before' => $item->ready_stock,
                'stock_after' => $item->ready_stock,
            ]);

            $createdNames[] = "{$item->name} (+{$qtyOrdered} {$item->unit})";
        }

        if ($createdNames === []) {
            return back()->withErrors(['item_ids' => 'Semua barang yang dipilih sudah memiliki order aktif.']);
        }

        return back()->with('status', count($createdNames).' order restock berhasil dibuat: '.Str::limit(implode(', ', $createdNames), 180));
    }

    /**
     * Mark an active restock order as received and add its quantity to item ready_stock.
     */
    public function receive(ReceiveRestockOrderRequest $request, RestockOrder $restockOrder): RedirectResponse
    {
        $user = $request->user();
        $quantity = (int) $request->validated('quantity');
        $newUnitPrice = $request->filled('unit_price') && $user->isAdmin()
            ? (int) $request->validated('unit_price')
            : null;
        $receiptNote = $request->validated('receipt_note');
        $expiresAt = $request->validated('expires_at');
        $photoPath = $request->file('receipt_photo')->store('receipt-photos', 'local');

        try {
            $result = DB::transaction(function () use ($restockOrder, $user, $quantity, $newUnitPrice, $photoPath, $receiptNote, $expiresAt): array {
                $lockedOrder = RestockOrder::whereKey($restockOrder->id)->lockForUpdate()->firstOrFail();

                if ($lockedOrder->status === RestockOrder::STATUS_CANCELLED) {
                    return ['field' => 'order', 'error' => 'Order ini sudah dibatalkan, jadi tidak bisa dikonfirmasi datang.'];
                }

                if ($lockedOrder->status !== RestockOrder::STATUS_ORDERED) {
                    return ['notice' => 'Order ini sudah dikonfirmasi datang sebelumnya.'];
                }

                $remaining = $lockedOrder->remainingQty();

                if ($quantity > $remaining) {
                    return ['field' => 'quantity', 'error' => "Sisa order ini tinggal {$remaining}; jumlah yang datang tidak boleh lebih dari itu."];
                }

                $item = $lockedOrder->item()->lockForUpdate()->firstOrFail();
                $stockBefore = $item->ready_stock;
                $stockAfter = $stockBefore + $quantity;
                $isComplete = $quantity === $remaining;
                $effectivePrice = $newUnitPrice ?? $lockedOrder->unit_price;

                $lockedOrder->update([
                    'qty_received' => $lockedOrder->qty_received + $quantity,
                    'unit_price' => $effectivePrice,
                    'status' => $isComplete ? RestockOrder::STATUS_RECEIVED : RestockOrder::STATUS_ORDERED,
                    'received_by' => $user->id,
                    'received_at' => now(),
                    'receipt_photo_path' => $photoPath,
                    'receipt_note' => filled($receiptNote) ? $receiptNote : null,
                ]);

                $item->update(array_filter([
                    'ready_stock' => $stockAfter,
                    'needs_manual_order' => $isComplete ? false : $item->needs_manual_order,
                    'default_unit_price' => $newUnitPrice,
                    'updated_by' => $user->id,
                ], fn (mixed $value): bool => $value !== null));
                $item->touch();

                StockMovement::record($item, $user, StockMovement::TYPE_IN, $quantity, $stockBefore, $receiptNote, $lockedOrder)
                    ->update([
                        'receipt_photo_path' => $photoPath,
                        'receipt_note' => filled($receiptNote) ? $receiptNote : null,
                        'expires_at' => $expiresAt,
                        'unit_price' => $effectivePrice,
                    ]);

                $progress = $isComplete ? 'lengkap' : "{$lockedOrder->qty_received} dari {$lockedOrder->qty_ordered}";
                ActivityLog::create([
                    'user_id' => $user->id,
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'action' => ActivityLog::ACTION_RECEIVE_ORDER,
                    'description' => Str::limit("Mengonfirmasi barang datang \"{$item->name}\" (+{$quantity} {$item->unit}, {$progress}). Stok bertambah dari {$stockBefore} menjadi {$stockAfter} {$item->unit}, dengan foto bukti.".(filled($receiptNote) ? " Catatan: {$receiptNote}" : ''), 255, ''),
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]);

                return ['item' => $item, 'complete' => $isComplete, 'remaining' => $remaining - $quantity];
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($photoPath);

            throw $exception;
        }

        if (isset($result['notice'])) {
            Storage::disk('local')->delete($photoPath);

            return back()->with('status', $result['notice']);
        }

        if (isset($result['error'])) {
            Storage::disk('local')->delete($photoPath);

            return back()->withErrors([$result['field'] => $result['error']]);
        }

        $item = $result['item'];
        $message = "Barang \"{$item->name}\" (+{$quantity} {$item->unit}) diterima oleh {$user->name} dan masuk ke Ready Stock.";

        if (! $result['complete']) {
            $message .= " Sisa {$result['remaining']} {$item->unit} masih Sedang Diorder.";
        }

        return back()->with('status', $message);
    }

    /**
     * Remove an active order that was entered by mistake; only the Track Record keeps a trace.
     */
    public function destroy(Request $request, RestockOrder $restockOrder): RedirectResponse
    {
        $user = $request->user();

        $result = DB::transaction(function () use ($restockOrder, $user): RestockOrder|string {
            $lockedOrder = RestockOrder::whereKey($restockOrder->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== RestockOrder::STATUS_ORDERED) {
                return $this->notOnOrderMessage($lockedOrder);
            }

            if ($lockedOrder->qty_received > 0) {
                return 'Sebagian order ini sudah diterima. Batalkan penerimaannya dulu di Riwayat Order, atau pilih "Order memang dibatalkan".';
            }

            $item = $lockedOrder->item()->firstOrFail();
            $lockedOrder->delete();
            $item->update(['updated_by' => $user->id]);
            $item->touch();

            ActivityLog::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'item_name' => $item->name,
                'action' => ActivityLog::ACTION_REMOVE_ORDER,
                'description' => "Menghapus order salah input \"{$item->name}\" sebanyak {$lockedOrder->qty_ordered} {$item->unit} (tanggal order {$lockedOrder->order_date->translatedFormat('d M Y')}).",
                'stock_before' => $item->ready_stock,
                'stock_after' => $item->ready_stock,
            ]);

            return $lockedOrder->setRelation('item', $item);
        });

        if (is_string($result)) {
            return back()->withErrors(['order' => $result]);
        }

        return back()->with('status', "Order \"{$result->item->name}\" ({$result->qty_ordered} {$result->item->unit}) dihapus karena salah input.");
    }

    /**
     * Cancel an active order for real (e.g. the supplier dropped it); it stays in the history with its reason.
     */
    public function cancel(CancelRestockOrderRequest $request, RestockOrder $restockOrder): RedirectResponse
    {
        $user = $request->user();
        $reason = $request->validated('reason');

        $result = DB::transaction(function () use ($restockOrder, $user, $reason): RestockOrder|string {
            $lockedOrder = RestockOrder::whereKey($restockOrder->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== RestockOrder::STATUS_ORDERED) {
                return $this->notOnOrderMessage($lockedOrder);
            }

            $lockedOrder->update([
                'status' => RestockOrder::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
            ]);

            $item = $lockedOrder->item()->firstOrFail();
            $item->update(['updated_by' => $user->id]);
            $item->touch();

            ActivityLog::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'item_name' => $item->name,
                'action' => ActivityLog::ACTION_CANCEL_ORDER,
                'description' => Str::limit("Membatalkan order \"{$item->name}\" sebanyak {$lockedOrder->qty_ordered} {$item->unit}. Alasan: {$reason}", 255, ''),
                'stock_before' => $item->ready_stock,
                'stock_after' => $item->ready_stock,
            ]);

            return $lockedOrder->setRelation('item', $item);
        });

        if (is_string($result)) {
            return back()->withErrors(['order' => $result]);
        }

        return back()->with('status', "Order \"{$result->item->name}\" dibatalkan dan tetap tercatat di Riwayat Order.");
    }

    /**
     * Reschedule the expected delivery date (ETA) of an active order.
     */
    public function updateExpectedDate(Request $request, RestockOrder $restockOrder): RedirectResponse
    {
        if ($restockOrder->status !== RestockOrder::STATUS_ORDERED) {
            return back()->withErrors(['order' => $this->notOnOrderMessage($restockOrder)]);
        }

        $validated = $request->validate([
            'expected_date' => ['required', 'date', 'after_or_equal:'.$restockOrder->order_date->toDateString()],
            'note' => ['nullable', 'string', 'max:150'],
        ], [
            'expected_date.required' => 'Tanggal perkiraan datang wajib diisi.',
            'expected_date.date' => 'Tanggal perkiraan datang tidak valid.',
            'expected_date.after_or_equal' => 'Perkiraan datang tidak boleh sebelum tanggal order.',
        ]);

        $user = $request->user();
        $oldEta = $restockOrder->expected_date?->translatedFormat('d M Y') ?? 'belum ditentukan';
        $newEta = Carbon::parse($validated['expected_date'])->translatedFormat('d M Y');
        $note = $validated['note'] ?? null;

        $restockOrder->update([
            'expected_date' => $validated['expected_date'],
        ]);

        $item = $restockOrder->item;

        ActivityLog::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'action' => ActivityLog::ACTION_RESCHEDULE_ORDER,
            'description' => Str::limit("Mengubah perkiraan datang order \"{$item->name}\" dari {$oldEta} menjadi {$newEta}.".(filled($note) ? " Catatan: {$note}" : ''), 255, ''),
            'stock_before' => $item->ready_stock,
            'stock_after' => $item->ready_stock,
        ]);

        return back()->with('status', "Perkiraan datang order \"{$item->name}\" diperbarui menjadi {$newEta}.");
    }

    /**
     * Undo a wrongly confirmed arrival: take the stock back out and put the order back on order.
     */
    public function revertReceipt(RevertReceiptRequest $request, RestockOrder $restockOrder): RedirectResponse
    {
        $user = $request->user();
        $note = $request->validated('note');

        $result = DB::transaction(function () use ($restockOrder, $user, $note): array {
            $lockedOrder = RestockOrder::whereKey($restockOrder->id)->lockForUpdate()->firstOrFail();
            $receipt = $lockedOrder->receipts()->reorder('id', 'desc')->first();

            if ($receipt === null || $lockedOrder->status === RestockOrder::STATUS_CANCELLED) {
                return ['error' => 'Tidak ada penerimaan yang bisa dibatalkan untuk order ini.'];
            }

            $item = $lockedOrder->item()->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === RestockOrder::STATUS_RECEIVED && $item->activeRestockOrders()->whereKeyNot($lockedOrder->id)->exists()) {
                return ['error' => "\"{$item->name}\" sudah punya order aktif lain. Selesaikan atau batalkan order itu dulu."];
            }

            if ($item->ready_stock < $receipt->quantity) {
                return ['error' => "Stok \"{$item->name}\" tinggal {$item->ready_stock} {$item->unit}, tidak cukup untuk menarik kembali {$receipt->quantity} {$item->unit}."];
            }

            $stockBefore = $item->ready_stock;
            $item->update(['ready_stock' => $stockBefore - $receipt->quantity, 'updated_by' => $user->id]);

            $receipt->update([
                'voided_at' => now(),
                'voided_by' => $user->id,
                'void_reason' => Str::limit(filled($note) ? "Salah konfirmasi: {$note}" : 'Salah konfirmasi barang datang', 100, ''),
            ]);

            $previous = $lockedOrder->receipts()->reorder('id', 'desc')->first();
            $lockedOrder->update([
                'qty_received' => max(0, $lockedOrder->qty_received - $receipt->quantity),
                'status' => RestockOrder::STATUS_ORDERED,
                'received_by' => $previous?->user_id,
                'received_at' => $previous?->created_at,
                'receipt_photo_path' => $previous?->receipt_photo_path,
                'receipt_note' => $previous?->receipt_note,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'item_name' => $item->name,
                'action' => ActivityLog::ACTION_REVERT_RECEIPT,
                'description' => Str::limit("Membatalkan penerimaan \"{$item->name}\" (-{$receipt->quantity} {$item->unit}); order kembali ke Sedang Diorder.".(filled($note) ? " Catatan: {$note}" : ''), 255, ''),
                'stock_before' => $stockBefore,
                'stock_after' => $item->ready_stock,
            ]);

            return ['photo' => $receipt->receipt_photo_path, 'item' => $item, 'quantity' => $receipt->quantity];
        });

        if (isset($result['error'])) {
            return back()->withErrors(['order' => $result['error']]);
        }

        if ($result['photo']) {
            Storage::disk('local')->delete($result['photo']);
        }

        return back()->with('status', "Penerimaan terakhir \"{$result['item']->name}\" dibatalkan. Stok dikurangi {$result['quantity']} {$result['item']->unit} dan order kembali ke Sedang Diorder.");
    }

    /**
     * Explain why an order that is no longer on order cannot be removed or cancelled.
     */
    private function notOnOrderMessage(RestockOrder $order): string
    {
        return $order->status === RestockOrder::STATUS_CANCELLED
            ? 'Order ini sudah dibatalkan sebelumnya.'
            : 'Order ini sudah diterima dan tidak bisa dibatalkan. Gunakan "Batalkan penerimaan" di Riwayat Order.';
    }

    /**
     * Stream the photo taken as proof that the goods arrived.
     */
    public function receiptPhoto(RestockOrder $restockOrder): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($restockOrder->receipt_photo_path && $disk->exists($restockOrder->receipt_photo_path), 404);

        return $disk->response($restockOrder->receipt_photo_path);
    }
}
