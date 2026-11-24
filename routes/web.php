<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LiveUpdateController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RestockOrderController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/', [AuthController::class, 'create'])->name('home');
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/panduan', GuideController::class)->name('guide.download');
    Route::get('/live/last-updated', LiveUpdateController::class)->name('live.last-updated');

    // Monitoring pages (Admin & Management)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/orders/active', [OrderController::class, 'active'])->name('orders.active');
    Route::get('/orders/out-of-stock', [OrderController::class, 'outOfStock'])->name('orders.out-of-stock');
    Route::get('/orders/history', [OrderController::class, 'history'])->name('orders.history');
    Route::get('/restock-orders/{restockOrder}/receipt-photo', [RestockOrderController::class, 'receiptPhoto'])->name('restock-orders.receipt-photo');

    // Admin-only pages & changes
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/orders/needs-order', [OrderController::class, 'needsOrder'])->name('orders.needs-order');

        Route::get('/items/stock-in', [ItemController::class, 'stockIn'])->name('items.stock-in');
        Route::get('/items/stock-out', [ItemController::class, 'stockOut'])->name('items.stock-out');
        Route::post('/items/{item}/stock-in', [StockMovementController::class, 'storeIn'])->name('items.stock-in.store');
        Route::post('/items/{item}/stock-out', [StockMovementController::class, 'storeOut'])->name('items.stock-out.store');

        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
        Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
        Route::patch('/items/{item}/toggle-manual-order', [ItemController::class, 'toggleManualOrder'])->name('items.toggle-manual-order');

        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('/items/{item}/restock-orders', [RestockOrderController::class, 'store'])->name('items.restock-orders.store');
        Route::patch('/restock-orders/{restockOrder}/receive', [RestockOrderController::class, 'receive'])->name('restock-orders.receive');
        Route::delete('/restock-orders/{restockOrder}', [RestockOrderController::class, 'destroy'])->name('restock-orders.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
