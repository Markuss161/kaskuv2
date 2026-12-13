<?php
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\PembelianController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Khusus admin
    Route::middleware('role:admin')->group(function () {
    Route::get('/', fn () => view('dashboard'))->name('dashboard');

    Route::resource('kategori', KategoriController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('produk', ProdukController::class)->except(['show', 'destroy']);
    Route::patch('produk/{produk}/status', [ProdukController::class, 'toggleStatus'])
    ->name('produk.status');

    Route::resource('supplier', SupplierController::class)->except(['show']);

    Route::resource('pembelian', PembelianController::class)
    ->only(['index', 'create', 'store', 'show']);
});

    // Admin dan kasir
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/penjualan', fn () => view('penjualan.index'))->name('penjualan');
    });
});
