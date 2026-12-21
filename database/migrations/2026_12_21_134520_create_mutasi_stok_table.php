<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $t) {
            $t->id('id_mutasi');
            $t->string('no_mutasi', 30)->unique();                   // contoh: MTS-20261220-001
            $t->dateTime('tanggal');                                  // waktu pengajuan / inisiasi
            $t->foreignId('id_toko_asal')->constrained('toko', 'id_toko')->restrictOnDelete();    // pengirim barang
            $t->foreignId('id_toko_tujuan')->constrained('toko', 'id_toko')->restrictOnDelete();  // penerima barang
            $t->foreignId('id_user_pengaju')->constrained('user', 'id_user')->restrictOnDelete();
            $t->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            // Kosong selama menunggu. Inisiasi Super Admin langsung disetujui (penyetuju = dirinya).
            $t->foreignId('id_user_penyetuju')->nullable()->constrained('user', 'id_user')->restrictOnDelete();
            $t->dateTime('tanggal_proses')->nullable();               // waktu disetujui / ditolak
            $t->string('keterangan', 255)->nullable();
            $t->string('alasan_penolakan', 255)->nullable();
            $t->timestamps();

            $t->index('status');
            $t->index(['id_toko_asal', 'id_toko_tujuan'], 'idx_mutasi_toko');
        });

        Schema::create('detail_mutasi_stok', function (Blueprint $t) {
            $t->id('id_detail');
            $t->foreignId('id_mutasi')->constrained('mutasi_stok', 'id_mutasi')->cascadeOnDelete();
            $t->foreignId('id_produk')->constrained('produk', 'id_produk')->restrictOnDelete();
            $t->unsignedInteger('jumlah');                            // harus lebih dari 0 (dijaga aplikasi)

            $t->unique(['id_mutasi', 'id_produk'], 'uq_detail_mutasi_produk');
        });

        // Pengaman tambahan di database: toko asal dan tujuan harus berbeda (MySQL 8.0.16+ / MariaDB 10.2+).
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE mutasi_stok ADD CONSTRAINT ck_mutasi_toko_beda CHECK (id_toko_asal <> id_toko_tujuan)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_mutasi_stok');
        Schema::dropIfExists('mutasi_stok');
    }
};
