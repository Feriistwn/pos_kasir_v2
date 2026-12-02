<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\TransactionReportController;
use Illuminate\Support\Facades\Route;

// Self-Order Customer via QR Meja (Publik, Tanpa Login)
Route::prefix('order')->name('order.')->group(function () {
    Route::get('/status/{invoice}', [CustomerOrderController::class, 'status'])->name('status');
    Route::get('/status/{invoice}/json', [CustomerOrderController::class, 'statusJson'])->name('status.json');
    Route::post('/status/{invoice}/simulate-qris', [CustomerOrderController::class, 'simulateQrisPayment'])->name('status.simulate-qris');
    Route::get('/{token}', [CustomerOrderController::class, 'menu'])->name('menu');
    Route::post('/{token}', [CustomerOrderController::class, 'store'])->name('store');
});

// Tamu (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Sudah Login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Fitur yang bisa diakses Admin dan Kasir (POS & Riwayat Transaksi)
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/transaksi', [PosController::class, 'store'])->name('pos.store');
        Route::get('/pos/pesanan-meja', [PosController::class, 'tableOrders'])->name('pos.table-orders');
        Route::post('/pos/pesanan-meja/{transaction}/proses', [PosController::class, 'markProcessing'])->name('pos.table-orders.process');
        Route::post('/pos/pesanan-meja/{transaction}/konfirmasi', [PosController::class, 'confirmTableOrder'])->name('pos.table-orders.confirm');
        Route::post('/pos/pesanan-meja/{transaction}/batal', [PosController::class, 'cancelTableOrder'])->name('pos.table-orders.cancel');
        Route::get('/pos/struk/{transaction}', [PosController::class, 'receipt'])->name('pos.receipt');
        Route::get('/transactions', [TransactionReportController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [TransactionReportController::class, 'show'])->name('transactions.show');
    });

    // Khusus Admin (Dashboard Ringkasan & Master Data)
    Route::middleware('role:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('products', ProductController::class)->except(['show']);

        Route::get('tables/print-all', [TableController::class, 'printAll'])->name('tables.print-all');
        Route::get('tables/{table}/print', [TableController::class, 'print'])->name('tables.print');
        Route::get('tables/{table}/download-qr', [TableController::class, 'downloadQr'])->name('tables.download-qr');
        Route::post('tables/{table}/regenerate-token', [TableController::class, 'regenerateToken'])->name('tables.regenerate-token');
        Route::resource('tables', TableController::class)->except(['show']);
    });
});
