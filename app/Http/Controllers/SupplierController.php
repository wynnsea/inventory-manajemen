<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\ActivityLog;
use App\Models\RestockOrder;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends Controller
{
    /**
     * Display the suppliers that deliver items along with order performance stats.
     */
    public function index(): View
    {
        $suppliers = Supplier::withCount('items')->orderBy('name')->get();

        $ordersBySupplier = RestockOrder::query()
            ->whereNotNull('supplier_name')
            ->get()
            ->groupBy('supplier_name');

        $supplierStats = $suppliers->mapWithKeys(function (Supplier $supplier) use ($ordersBySupplier): array {
            $orders = $ordersBySupplier->get($supplier->name, collect());
            $activeOrders = $orders->where('status', RestockOrder::STATUS_ORDERED);
            $receivedOrders = $orders->where('status', RestockOrder::STATUS_RECEIVED);

            return [
                $supplier->id => [
                    'active_orders_count' => $activeOrders->count(),
                    'received_orders_count' => $receivedOrders->count(),
                    'late_orders_count' => $activeOrders->filter(fn (RestockOrder $order): bool => $order->isLate())->count(),
                    'total_spend' => (int) $receivedOrders->sum(fn (RestockOrder $order): int => (int) $order->totalPrice()),
                ],
            ];
        });

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'supplierStats' => $supplierStats,
        ]);
    }

    /**
     * Store a newly created supplier.
     */
    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'item_name' => "Supplier: {$supplier->name}",
            'action' => ActivityLog::ACTION_CREATE_SUPPLIER,
            'description' => "Menambahkan data supplier baru \"{$supplier->name}\"".(filled($supplier->contact_person) ? " (Kontak: {$supplier->contact_person})" : '').'.',
        ]);

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$supplier->name}\" berhasil ditambahkan.");
    }

    /**
     * Update the specified supplier.
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update([
            'name' => $request->validated('name'),
            'contact_person' => $request->validated('contact_person'),
            'phone' => $request->validated('phone'),
            'address' => $request->validated('address'),
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'item_name' => "Supplier: {$supplier->name}",
            'action' => ActivityLog::ACTION_UPDATE_SUPPLIER,
            'description' => "Memperbarui data supplier \"{$supplier->name}\".",
        ]);

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$supplier->name}\" berhasil diperbarui.");
    }

    /**
     * Remove the specified supplier; its items stay, without a supplier.
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplierName = $supplier->name;
        $supplier->delete();

        ActivityLog::create([
            'user_id' => auth()->id(),
            'item_name' => "Supplier: {$supplierName}",
            'action' => ActivityLog::ACTION_DELETE_SUPPLIER,
            'description' => "Menghapus data supplier \"{$supplierName}\".",
        ]);

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$supplierName}\" berhasil dihapus.");
    }
}
