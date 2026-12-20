<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penjualan lama dianggap tunai.
        Schema::table('penjualan', function (Blueprint $t) {
            $t->enum('metode_bayar', ['tunai', 'nontunai'])->default('tunai')->after('kembalian');
        });

        // id_dompet NULL hanya untuk data lama (sebelum fitur dompet); data baru selalu terisi.
        Schema::table('pembelian', function (Blueprint $t) {
            $t->foreignId('id_dompet')->nullable()->after('id_user')
                ->constrained('dompet', 'id_dompet')->restrictOnDelete();
        });

        Schema::table('biaya_operasional', function (Blueprint $t) {
            $t->foreignId('id_dompet')->nullable()->after('id_user')
                ->constrained('dompet', 'id_dompet')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('biaya_operasional', fn (Blueprint $t) => $t->dropConstrainedForeignId('id_dompet'));
        Schema::table('pembelian', fn (Blueprint $t) => $t->dropConstrainedForeignId('id_dompet'));
        Schema::table('penjualan', fn (Blueprint $t) => $t->dropColumn('metode_bayar'));
    }
};
