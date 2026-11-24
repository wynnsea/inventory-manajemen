<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiveRestockOrderRequest;
use App\Http\Requests\StoreRestockOrderRequest;
use App\Models\Item;
use App\Models\RestockOrder;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RestockOrderController extends Controller
{
    /**
     * Place an order for an item; an item can only have one order running at a time.
     */
    public function store(StoreRestockOrderRequest $request, Item $item): RedirectResponse
    {
        if ($item->activeRestockOrders()->exists()) {
            return back()->withErrors(['qty_ordered' => "\"{$item->name}\" masih punya order yang belum datang."]);
        }

        $order = $item->restockOrders()->create([
            ...$request->safe()->only(['qty_ordered', 'unit_price', 'order_date']),
            'status' => RestockOrder::STATUS_ORDERED,
            'ordered_by' => $request->user()->id,
        ]);

        $item->update(['updated_by' => $request->user()->id]);
        $item->touch();

        return back()->with('status', "Order \"{$item->name}\" sebanyak {$order->qty_ordered} {$item->unit} dibuat (total ".RestockOrder::formatRupiah($order->totalPrice() ?? 0).').');
    }

    /**
     * Confirm that an order arrived, with a photo as proof; its quantity is added to the stock.
     */
    public function receive(ReceiveRestockOrderRequest $request, RestockOrder $restockOrder): RedirectResponse
    {
        $user = $request->user();
        $photoPath = $request->file('receipt_photo')->store('receipt-photos', 'local');

        try {
            $receivedItem = DB::transaction(function () use ($restockOrder, $user, $photoPath): ?Item {
                $lockedOrder = RestockOrder::whereKey($restockOrder->id)->lockForUpdate()->firstOrFail();

                if ($lockedOrder->status !== RestockOrder::STATUS_ORDERED) {
                    return null;
                }

                $item = $lockedOrder->item()->lockForUpdate()->firstOrFail();
                $stockBefore = $item->ready_stock;

                $lockedOrder->update([
                    'status' => RestockOrder::STATUS_RECEIVED,
                    'received_by' => $user->id,
                    'received_at' => now(),
                    'receipt_photo_path' => $photoPath,
                ]);

                $item->update([
                    'ready_stock' => $stockBefore + $lockedOrder->qty_ordered,
                    'needs_manual_order' => false,
                    'updated_by' => $user->id,
                ]);

                StockMovement::record($item, $user, StockMovement::TYPE_IN, $lockedOrder->qty_ordered, $stockBefore, null, $lockedOrder);

                return $item;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($photoPath);

            throw $exception;
        }

        if ($receivedItem === null) {
            Storage::disk('local')->delete($photoPath);

            return back()->with('status', 'Order ini sudah dikonfirmasi datang sebelumnya.');
        }

        return back()->with('status', "Barang \"{$receivedItem->name}\" (+{$restockOrder->qty_ordered} {$receivedItem->unit}) diterima dan masuk ke stok.");
    }

    /**
     * Delete an order that has not arrived yet.
     */
    public function destroy(Request $request, RestockOrder $restockOrder): RedirectResponse
    {
        if ($restockOrder->status !== RestockOrder::STATUS_ORDERED) {
            return back()->withErrors(['order' => 'Order yang sudah diterima tidak bisa dihapus.']);
        }

        $item = $restockOrder->item;
        $restockOrder->delete();
        $item->update(['updated_by' => $request->user()->id]);
        $item->touch();

        return back()->with('status', "Order \"{$item->name}\" dihapus.");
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
