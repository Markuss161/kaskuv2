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
        Schema::create('produk', function (Blueprint $t) {
    $t->id('id_produk');
    $t->string('kode_produk', 30)->unique();
    $t->string('nama_produk', 150);
    $t->foreignId('id_kategori')->constrained('kategori', 'id_kategori')->restrictOnDelete();
    $t->decimal('harga_beli', 15, 2)->default(0);
    $t->decimal('harga_jual', 15, 2)->default(0);
    $t->string('satuan', 20);
    $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
    $t->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
