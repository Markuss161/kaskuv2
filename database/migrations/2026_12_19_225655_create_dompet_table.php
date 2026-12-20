<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dompet: 2 milik Super Admin (id_toko NULL) + 2 per toko (tunai & non-tunai).
        Schema::create('dompet', function (Blueprint $t) {
            $t->id('id_dompet');
            $t->foreignId('id_toko')->nullable()->constrained('toko', 'id_toko')->restrictOnDelete();
            $t->enum('jenis', ['tunai', 'nontunai']);
            $t->decimal('saldo', 15, 2)->default(0);     // tidak boleh negatif; diubah hanya lewat DompetService
            $t->timestamps();

            // MySQL tidak menganggap NULL sama, jadi keunikan dompet Super Admin dijaga aplikasi.
            $t->unique(['id_toko', 'jenis'], 'uq_dompet_toko_jenis');
        });

        // Buku besar: setiap perubahan saldo satu baris. Hanya bertambah (tidak diubah/dihapus).
        Schema::create('transaksi_dompet', function (Blueprint $t) {
            $t->id('id_transaksi');
            $t->foreignId('id_dompet')->constrained('dompet', 'id_dompet')->restrictOnDelete();
            $t->enum('jenis_transaksi', [
                'penjualan', 'pembelian', 'biaya', 'gaji',
                'transfer_masuk', 'transfer_keluar', 'penyesuaian', 'pembatalan',
            ]);
            $t->decimal('jumlah', 15, 2);                // positif = uang masuk, negatif = uang keluar
            $t->decimal('saldo_sesudah', 15, 2);
            // Bukan foreign key: riwayat tetap utuh walau biaya/gaji asalnya sudah dihapus.
            // Untuk 'pembatalan' berisi id_transaksi yang dibatalkan.
            $t->unsignedBigInteger('referensi_id')->nullable();
            $t->dateTime('tanggal');
            $t->string('keterangan', 255)->nullable();
            $t->foreignId('id_user')->constrained('user', 'id_user')->restrictOnDelete();

            $t->index(['id_dompet', 'tanggal']);
            $t->index(['jenis_transaksi', 'referensi_id'], 'idx_transaksi_dompet_ref');
        });

        // Data yang sudah ada: buat dompet untuk toko lama + dua dompet Super Admin.
        $sekarang = now();
        foreach ([null, ...DB::table('toko')->pluck('id_toko')->all()] as $idToko) {
            foreach (['tunai', 'nontunai'] as $jenis) {
                DB::table('dompet')->insert([
                    'id_toko' => $idToko, 'jenis' => $jenis, 'saldo' => 0,
                    'created_at' => $sekarang, 'updated_at' => $sekarang,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_dompet');
        Schema::dropIfExists('dompet');
    }
};
