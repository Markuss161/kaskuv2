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
        Schema::create('pembelian', function (Blueprint $t) {
            $t->id('id_pembelian');
            $t->string('no_faktur', 40);
            $t->date('tanggal');
            $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();
            $t->foreignId('id_supplier')->constrained('supplier', 'id_supplier')->restrictOnDelete();
            $t->foreignId('id_user')->constrained('user', 'id_user')->restrictOnDelete();
            $t->decimal('total', 15, 2);
            $t->timestamps();

            $t->unique(['id_toko', 'no_faktur']);
            $t->index(['id_toko', 'tanggal']);
            });
        }

            public function down(): void
        {
            Schema::dropIfExists('pembelian');
    }
};
