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
        Schema::create('stok_toko', function (Blueprint $t) {
            $t->foreignId('id_produk')->constrained('produk', 'id_produk')->restrictOnDelete();
            $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();
            $t->unsignedInteger('stok')->default(0);
            $t->unsignedInteger('stok_minimum')->default(0);

            $t->primary(['id_produk', 'id_toko']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_toko');
    }
};
