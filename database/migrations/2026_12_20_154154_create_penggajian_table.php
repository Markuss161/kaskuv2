<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggajian', function (Blueprint $t) {
            $t->id('id_gaji');
            $t->foreignId('id_pegawai')->constrained('pegawai', 'id_pegawai')->restrictOnDelete();
            $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();   // disalin dari pegawai
            $t->unsignedTinyInteger('periode_bulan');                                          // 1-12
            $t->year('periode_tahun');
            $t->decimal('gaji_pokok', 12, 2);                                                  // disalin saat pembayaran
            $t->decimal('tunjangan', 12, 2)->default(0);
            $t->decimal('bonus', 12, 2)->default(0);
            $t->decimal('potongan', 12, 2)->default(0);
            $t->decimal('total_gaji', 12, 2);                                                  // pokok + tunjangan + bonus - potongan
            $t->date('tanggal_bayar');
            $t->foreignId('id_user')->constrained('user', 'id_user')->restrictOnDelete();
            $t->foreignId('id_dompet')->constrained('dompet', 'id_dompet')->restrictOnDelete();
            $t->timestamps();

            // Satu pegawai hanya digaji sekali per periode. Data salah dihapus lalu dicatat ulang.
            $t->unique(['id_pegawai', 'periode_bulan', 'periode_tahun'], 'uq_gaji_pegawai_periode');
            $t->index(['id_toko', 'periode_tahun', 'periode_bulan'], 'idx_gaji_toko_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggajian');
    }
};
