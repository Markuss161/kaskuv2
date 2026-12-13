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
        Schema::create('detail_pembelian', function (Blueprint $t) {
            $t->id('id_detail');
            $t->foreignId('id_pembelian')->constrained('pembelian', 'id_pembelian')->cascadeOnDelete();
            $t->foreignId('id_produk')->constrained('produk', 'id_produk')->restrictOnDelete();
            $t->decimal('harga_beli', 15, 2);
            $t->unsignedInteger('jumlah');
            $t->decimal('subtotal', 15, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pembelian');
    }
};
