<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\MerchantAuthController;
use App\Http\Controllers\Merchant\CatalogController;
use App\Http\Controllers\Merchant\OrderController;
use App\Http\Controllers\Merchant\VoucherRevealController;
use App\Http\Controllers\Merchant\WalletController;
use App\Http\Middleware\EnsureMerchantActive;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Guest merchant authentication routes
Route::middleware('guest:merchant')->group(function () {
    Route::get('/login', [MerchantAuthController::class, 'create'])->name('merchant.login');
    Route::post('/login', [MerchantAuthController::class, 'store'])->name('merchant.login.store');
});

// Authenticated merchant routes
Route::middleware([EnsureMerchantActive::class])->group(function () {
    Route::get('/', function () {
        return Inertia::render('Home');
    })->name('merchant.home');

    Route::get('/products', [CatalogController::class, 'index'])->name('merchant.products.index');
    Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->name('merchant.products.show');

    Route::get('/wallet', [WalletController::class, 'index'])->name('merchant.wallet.index');
    Route::post('/wallet/demo-topup', [WalletController::class, 'demoTopup'])->name('merchant.wallet.demo-topup');

    Route::get('/orders', [OrderController::class, 'index'])->name('merchant.orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('merchant.orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('merchant.orders.show');
    Route::post('/orders/{order}/voucher/reveal', [VoucherRevealController::class, 'reveal'])->name('merchant.orders.voucher.reveal');
    Route::post('/orders/{order}/voucher/audit', [VoucherRevealController::class, 'audit'])->name('merchant.orders.voucher.audit');
    Route::get('/orders/{order}/receipt', [VoucherRevealController::class, 'receipt'])->name('merchant.orders.receipt');

    Route::post('/logout', [MerchantAuthController::class, 'destroy'])->name('merchant.logout');
    Route::get('/api/me', [MerchantAuthController::class, 'me'])->name('merchant.me');
});

// Offline static fallback
Route::get('/offline', function () {
    return Inertia::render('Offline');
})->name('offline');
