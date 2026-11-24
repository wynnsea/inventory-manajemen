<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LiveUpdateController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\RestockOrderController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/', [AuthController::class, 'create'])->name('home');
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::get('/panduan', GuideController::class)->name('guide.download');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update');

    // Staff are redirected to their stock out page from here.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/live/last-updated', LiveUpdateController::class)->name('live.last-updated');

    // Read-only monitoring pages (Admin & Management)
    Route::middleware('role:admin,management')->group(function (): void {
        Route::get('/items', [ItemController::class, 'index'])->name('items.index');
        Route::get('/items/export', [ItemController::class, 'export'])->name('items.export');
        Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/orders/needs-order', [OrderController::class, 'needsOrder'])->name('orders.needs-order');
        Route::get('/orders/out-of-stock', [OrderController::class, 'outOfStock'])->name('orders.out-of-stock');
        Route::get('/orders/history', [OrderController::class, 'history'])->name('orders.history');
        Route::get('/orders/history/export', [OrderController::class, 'exportHistory'])->name('orders.history.export');
    });

    // Pages every role can read (staff see only their own history)
    Route::middleware('role:admin,management,staff')->group(function (): void {
        Route::get('/orders/active', [OrderController::class, 'active'])->name('orders.active');
        Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
        Route::get('/stock-movements/export', [StockMovementController::class, 'export'])->name('stock-movements.export');
        Route::get('/restock-orders/{restockOrder}/receipt-photo', [RestockOrderController::class, 'receiptPhoto'])->name('restock-orders.receipt-photo');
        Route::get('/stock-movements/{stockMovement}/receipt-photo', [StockMovementController::class, 'receiptPhoto'])->name('stock-movements.receipt-photo');
    });

    // Warehouse work (Admin & Staff)
    Route::middleware('role:admin,staff')->group(function (): void {
        Route::get('/items/stock-out', [ItemController::class, 'stockOut'])->name('items.stock-out');
        Route::post('/items/{item}/stock-out', [StockMovementController::class, 'storeOut'])->name('items.stock-out.store');
        Route::patch('/restock-orders/{restockOrder}/receive', [RestockOrderController::class, 'receive'])->name('restock-orders.receive');
        Route::patch('/stock-movements/{stockMovement}/resolve', [StockMovementController::class, 'resolve'])->name('stock-movements.resolve');
        Route::patch('/stock-movements/{stockMovement}/clear-expiry', [StockMovementController::class, 'clearExpiry'])->name('stock-movements.clear-expiry');
    });

    // Admin-only pages & mutations
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/activity-logs/export', [ActivityLogController::class, 'export'])->name('activity-logs.export');

        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::get('/items/stock-in', [ItemController::class, 'stockIn'])->name('items.stock-in');
        Route::get('/stock-opname', [StockOpnameController::class, 'index'])->name('stock-opname.index');
        Route::post('/stock-opname', [StockOpnameController::class, 'store'])->name('stock-opname.store');
        Route::post('/items/{item}/stock-in', [StockMovementController::class, 'storeIn'])->name('items.stock-in.store');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::patch('/items/{item}/archive', [ItemController::class, 'archive'])->name('items.archive');
        Route::patch('/items/{item}/restore', [ItemController::class, 'restore'])->name('items.restore');
        Route::patch('/items/{item}/toggle-manual-order', [ItemController::class, 'toggleManualOrder'])->name('items.toggle-manual-order');

        Route::post('/orders/batch', [RestockOrderController::class, 'storeBatch'])->name('orders.batch.store');
        Route::post('/items/{item}/restock-orders', [RestockOrderController::class, 'store'])->name('items.restock-orders.store');
        Route::delete('/restock-orders/{restockOrder}', [RestockOrderController::class, 'destroy'])->name('restock-orders.destroy');
        Route::patch('/restock-orders/{restockOrder}/cancel', [RestockOrderController::class, 'cancel'])->name('restock-orders.cancel');
        Route::patch('/restock-orders/{restockOrder}/expected-date', [RestockOrderController::class, 'updateExpectedDate'])->name('restock-orders.update-expected-date');
        Route::patch('/restock-orders/{restockOrder}/revert-receipt', [RestockOrderController::class, 'revertReceipt'])->name('restock-orders.revert-receipt');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
