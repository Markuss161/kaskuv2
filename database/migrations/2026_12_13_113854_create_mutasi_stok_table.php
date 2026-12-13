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
        Schema::create('mutasi_stok', function (Blueprint $t) {
            $t->id('id_mutasi');
            $t->foreignId('id_produk')->constrained('produk', 'id_produk')->restrictOnDelete();
            $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();
            $t->enum('jenis', ['penjualan', 'pembelian', 'penyesuaian']);
            $t->integer('jumlah');                       // positif = masuk, negatif = keluar
            $t->unsignedBigInteger('referensi_id')->nullable();
            $t->dateTime('tanggal');
            $t->foreignId('id_user')->constrained('user', 'id_user')->restrictOnDelete();

            $t->index(['id_toko', 'id_produk', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
