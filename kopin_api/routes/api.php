<?php

use App\Http\Controllers\Api\V1\Admin\RegistrationController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\AngsuranController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\NotifikasiController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PinjamanController;
use App\Http\Controllers\Api\V1\ProdukController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SimpananController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Autentikasi publik
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    });

    // Rute terautentikasi & akun aktif
    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::get('/me', [ProfileController::class, 'show']);
        Route::put('/me', [ProfileController::class, 'update']);

        // Notifikasi
        Route::get('/notifications', [NotifikasiController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotifikasiController::class, 'markRead']);

        // Simpanan
        Route::get('/savings/types', [SimpananController::class, 'types']);
        Route::get('/savings', [SimpananController::class, 'index']);
        Route::post('/savings', [SimpananController::class, 'store'])
            ->middleware('role:anggota,petugas');
        Route::post('/savings/{id}/verify', [SimpananController::class, 'verify'])
            ->middleware('role:admin,petugas');
        Route::post('/savings/{id}/reversal', [SimpananController::class, 'reversal'])
            ->middleware('role:admin,petugas');

        // Pinjaman & Angsuran
        Route::get('/loans/policies', [PinjamanController::class, 'policies']);
        Route::post('/loans/simulate', [PinjamanController::class, 'simulate']);
        Route::get('/loans', [PinjamanController::class, 'index']);
        Route::get('/loans/{id}', [PinjamanController::class, 'show']);
        Route::post('/loans', [PinjamanController::class, 'store'])
            ->middleware('role:anggota');
        Route::post('/admin/loans/{id}/decision', [PinjamanController::class, 'decision'])
            ->middleware('role:admin');
        Route::post('/admin/loans/{id}/disburse', [PinjamanController::class, 'disburse'])
            ->middleware('role:admin,petugas');

        Route::get('/installments', [AngsuranController::class, 'index']);
        Route::post('/installments/{id}/payments', [AngsuranController::class, 'pay'])
            ->middleware('role:anggota,petugas');
        Route::post('/installment-payments/{id}/verify', [AngsuranController::class, 'verify'])
            ->middleware('role:admin,petugas');

        // Produk & Stok
        Route::get('/categories', [ProdukController::class, 'categories']);
        Route::get('/products', [ProdukController::class, 'index']);
        Route::get('/products/{id}', [ProdukController::class, 'show']);
        Route::middleware('role:admin,petugas')->prefix('admin')->group(function () {
            Route::post('/products', [ProdukController::class, 'store']);
            Route::put('/products/{id}', [ProdukController::class, 'update']);
            Route::post('/products/{id}/stock-movements', [ProdukController::class, 'storeStockMovement']);
            Route::get('/stock-movements', [ProdukController::class, 'stockMovements']);
            Route::get('/members', [ReportController::class, 'members']);
        });

        // Keranjang, Checkout & Pesanan
        Route::middleware('role:anggota')->group(function () {
            Route::get('/cart', [CartController::class, 'show']);
            Route::post('/cart/items', [CartController::class, 'addItem']);
            Route::patch('/cart/items/{id}', [CartController::class, 'updateItem']);
            Route::delete('/cart/items/{id}', [CartController::class, 'removeItem']);
            Route::post('/checkout', [OrderController::class, 'checkout']);
        });

        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::post('/orders/{id}/payments', [OrderController::class, 'pay'])
            ->middleware('role:anggota,petugas');
        Route::post('/order-payments/{id}/verify', [OrderController::class, 'verifyPayment'])
            ->middleware('role:admin,petugas');
        Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus']);

        // Rute khusus Admin
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/registrations', [RegistrationController::class, 'index']);
            Route::patch('/registrations/{id}', [RegistrationController::class, 'update']);
            Route::get('/reports/summary', [ReportController::class, 'summary']);
            Route::get('/reports/savings', [ReportController::class, 'savings']);
            Route::get('/reports/loans', [ReportController::class, 'loans']);
            Route::get('/reports/sales', [ReportController::class, 'sales']);
            Route::get('/reports/stock', [ReportController::class, 'stock']);
            Route::get('/reports/{type}/pdf', [ReportController::class, 'exportPdf']);
            Route::get('/audit-logs', [ReportController::class, 'auditLogs']);
        });
    });
});
