<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('penjualan', function (Blueprint $t) {
        $t->id('id_penjualan');
        $t->string('no_transaksi', 30)->unique();
        $t->dateTime('tanggal');
        $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();
        $t->foreignId('id_user')->constrained('user', 'id_user')->restrictOnDelete();
        $t->decimal('total', 15, 2);                 // setelah diskon
        $t->decimal('diskon', 15, 2)->default(0);
        $t->decimal('bayar', 15, 2);
        $t->decimal('kembalian', 15, 2)->default(0);
        $t->timestamps();

        $t->index(['id_toko', 'tanggal']);
    });

    Schema::create('detail_penjualan', function (Blueprint $t) {
        $t->id('id_detail');
        $t->foreignId('id_penjualan')->constrained('penjualan', 'id_penjualan')->cascadeOnDelete();
        $t->foreignId('id_produk')->constrained('produk', 'id_produk')->restrictOnDelete();
        $t->decimal('harga_beli', 15, 2);            // disalin saat transaksi (HPP)
        $t->decimal('harga_jual', 15, 2);            // disalin saat transaksi
        $t->unsignedInteger('jumlah');
        $t->decimal('subtotal', 15, 2);

        $t->index('id_produk');
    });
}

public function down(): void
{
    Schema::dropIfExists('detail_penjualan');
    Schema::dropIfExists('penjualan');
}
};
