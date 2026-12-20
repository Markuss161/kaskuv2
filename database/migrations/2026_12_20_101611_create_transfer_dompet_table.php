<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_dompet', function (Blueprint $t) {
            $t->id('id_transfer');
            $t->string('no_transfer', 30)->unique();                 // contoh: TRF-20261220-001
            $t->dateTime('tanggal');                                  // waktu pengajuan / transfer
            $t->foreignId('id_dompet_asal')->constrained('dompet', 'id_dompet')->restrictOnDelete();
            $t->foreignId('id_dompet_tujuan')->constrained('dompet', 'id_dompet')->restrictOnDelete();
            $t->decimal('jumlah', 15, 2);
            $t->foreignId('id_user_pengaju')->constrained('user', 'id_user')->restrictOnDelete();
            $t->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            // Kosong selama menunggu dan untuk transfer yang tidak memerlukan persetujuan.
            $t->foreignId('id_user_penyetuju')->nullable()->constrained('user', 'id_user')->restrictOnDelete();
            $t->dateTime('tanggal_proses')->nullable();               // waktu disetujui / ditolak
            $t->string('keterangan', 255)->nullable();
            $t->string('alasan_penolakan', 255)->nullable();
            $t->timestamps();

            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_dompet');
    }
};
