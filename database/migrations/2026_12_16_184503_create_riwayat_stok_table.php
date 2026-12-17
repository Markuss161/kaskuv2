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
        Schema::create('riwayat_stok', function (Blueprint $t) {
            $t->id('id_riwayat');
            $t->foreignId('id_produk')->constrained('produk', 'id_produk')->restrictOnDelete();
            $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();
            $t->enum('jenis', ['penjualan', 'pembelian', 'mutasi_masuk', 'mutasi_keluar', 'penyesuaian']);
            $t->integer('jumlah');                          // positif = masuk, negatif = keluar
            $t->unsignedInteger('stok_sesudah');            // saldo stok setelah kejadian ini
            $t->unsignedBigInteger('referensi_id')->nullable(); // id penjualan/pembelian/mutasi
            $t->dateTime('tanggal');
            $t->foreignId('id_user')->constrained('user', 'id_user')->restrictOnDelete();

            $t->index(['id_toko', 'id_produk', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_stok');
    }
};
