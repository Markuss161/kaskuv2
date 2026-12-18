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
        Schema::create('kategori_biaya', function (Blueprint $t) {
            $t->id('id_kategori_biaya');
            $t->string('nama_kategori_biaya', 50)->unique();
        });

        Schema::create('biaya_operasional', function (Blueprint $t) {
            $t->id('id_biaya');
            $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();
            $t->foreignId('id_kategori_biaya')->constrained('kategori_biaya', 'id_kategori_biaya')->restrictOnDelete();
            $t->unsignedTinyInteger('periode_bulan');          // 1-12
            $t->year('periode_tahun');
            $t->decimal('jumlah', 12, 2);
            $t->date('tanggal_bayar');
            $t->date('tanggal_mulai')->nullable();             // khusus sewa
            $t->date('tanggal_selesai')->nullable();           // khusus sewa
            $t->string('keterangan', 255)->nullable();
            $t->foreignId('id_user')->constrained('user', 'id_user')->restrictOnDelete();
            $t->timestamps();

            $t->unique(['id_toko', 'id_kategori_biaya', 'periode_bulan', 'periode_tahun'], 'uq_biaya_periode');
            $t->index(['id_toko', 'periode_tahun', 'periode_bulan'], 'idx_biaya_toko_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biaya_operasional');
        Schema::dropIfExists('kategori_biaya');
    }
};
