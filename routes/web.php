<?php

use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\PembelianController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\TransferDompetController;
use App\Http\Controllers\Admin\TokoController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\StokTokoController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\Admin\BiayaOperasionalController;
use App\Http\Controllers\Admin\DompetController;
use App\Http\Controllers\Admin\PegawaiController;
use App\Http\Controllers\Admin\PenggajianController;
use App\Http\Controllers\Admin\MutasiStokController;
use App\Http\Controllers\Admin\LaporanController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'scope.toko'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Super Admin: data master + toko
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('toko', TokoController::class)->except(['show', 'destroy']);
        Route::patch('toko/{toko}/status', [TokoController::class, 'toggleStatus'])->name('toko.status');

        Route::resource('kategori', KategoriController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('produk', ProdukController::class)->except(['index', 'show', 'destroy']);
        Route::patch('produk/{produk}/status', [ProdukController::class, 'toggleStatus'])->name('produk.status');

        Route::resource('supplier', SupplierController::class)->except(['index', 'show']);

                // Penyesuaian saldo dompet (saldo awal / koreksi)
        Route::post('dompet/{dompet}/penyesuaian', [DompetController::class, 'sesuaikan'])->name('dompet.sesuaikan');


        // Persetujuan setoran dari toko
        Route::post('transfer/{transfer}/setujui', [TransferDompetController::class, 'setujui'])->name('transfer.setujui');
        Route::post('transfer/{transfer}/tolak', [TransferDompetController::class, 'tolak'])->name('transfer.tolak');

                // Persetujuan permintaan mutasi stok dari Admin
        Route::post('mutasi/{mutasi}/setujui', [MutasiStokController::class, 'setujui'])->name('mutasi.setujui');
        Route::post('mutasi/{mutasi}/tolak', [MutasiStokController::class, 'tolak'])->name('mutasi.tolak');
    });

    // Super Admin (kelola) + Admin (lihat)
    Route::middleware('role:superadmin,admin')->group(function () {
        Route::get('produk', [ProdukController::class, 'index'])->name('produk.index');
        Route::get('supplier', [SupplierController::class, 'index'])->name('supplier.index');
        Route::get('stok', [StokTokoController::class, 'index'])->name('stok.index');
                Route::get('dompet', [DompetController::class, 'index'])->name('dompet.index');

        // Transfer dompet (route 'transfer/buat' harus di atas 'transfer/{transfer}')
        Route::get('transfer', [TransferDompetController::class, 'index'])->name('transfer.index');
        Route::get('transfer/buat', [TransferDompetController::class, 'create'])->name('transfer.create');
        Route::post('transfer', [TransferDompetController::class, 'store'])->name('transfer.store');
        Route::get('transfer/{transfer}', [TransferDompetController::class, 'show'])->name('transfer.show');
        Route::patch('stok/{produk}/minimum', [StokTokoController::class, 'updateMinimum'])->name('stok.minimum');
                // Mutasi stok (route 'mutasi/buat' harus di atas 'mutasi/{mutasi}')
        Route::get('mutasi', [MutasiStokController::class, 'index'])->name('mutasi.index');
        Route::get('mutasi/buat', [MutasiStokController::class, 'create'])->name('mutasi.create');
        Route::post('mutasi', [MutasiStokController::class, 'store'])->name('mutasi.store');
        Route::get('mutasi/{mutasi}', [MutasiStokController::class, 'show'])->name('mutasi.show');

                // Laporan (hanya-baca). Admin otomatis terkunci ke tokonya di controller.
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/penjualan', [LaporanController::class, 'penjualan'])->name('laporan.penjualan');
        Route::get('laporan/pembelian', [LaporanController::class, 'pembelian'])->name('laporan.pembelian');
        Route::get('laporan/biaya', [LaporanController::class, 'biaya'])->name('laporan.biaya');
        Route::get('laporan/laba-rugi', [LaporanController::class, 'labaRugi'])->name('laporan.laba-rugi');
        Route::get('laporan/arus-kas', [LaporanController::class, 'arusKas'])->name('laporan.arus-kas');

        // Super Admin: admin & kasir semua toko. Admin: kasir tokonya saja.
        Route::resource('user', UserController::class)->except(['show', 'destroy']);
    });

    // Admin saja
    Route::middleware('role:admin')->group(function () {
        Route::resource('pembelian', PembelianController::class)
            ->only(['index', 'create', 'store', 'show']);

        Route::resource('biaya', BiayaOperasionalController::class)
            ->only(['index', 'store', 'edit', 'update', 'destroy']);

        // Pegawai (hapus hanya bila belum pernah digaji; selain itu dinonaktifkan)
        Route::resource('pegawai', PegawaiController::class)->except(['show']);
        Route::patch('pegawai/{pegawai}/status', [PegawaiController::class, 'toggleStatus'])->name('pegawai.status');

        // Penggajian (data gaji tidak diubah; salah = hapus lalu catat ulang)
        Route::get('gaji', [PenggajianController::class, 'index'])->name('gaji.index');
        Route::post('gaji', [PenggajianController::class, 'store'])->name('gaji.store');
        Route::get('gaji/{gaji}/slip', [PenggajianController::class, 'slip'])->name('gaji.slip');
        Route::delete('gaji/{gaji}', [PenggajianController::class, 'destroy'])->name('gaji.destroy');
    });


    // Admin dan kasir
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan');
        Route::get('/penjualan/cari-produk', [PenjualanController::class, 'cari'])->name('penjualan.cari');
        Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
});

    // Semua peran (akses toko dibatasi di controller)
    Route::get('/penjualan/{penjualan}/struk', [PenjualanController::class, 'struk'])->name('penjualan.struk');
    Route::get('/riwayat-penjualan', [PenjualanController::class, 'riwayat'])->name('riwayat.index');

});
