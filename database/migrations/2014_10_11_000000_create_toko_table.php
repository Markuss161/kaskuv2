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
       Schema::create('toko', function (Blueprint $t) {
            $t->id('id_toko');
            $t->string('kode_toko', 10)->unique();
            $t->string('nama_toko', 120)->unique();
            $t->string('alamat')->nullable();
            $t->string('telepon', 20)->nullable();
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('toko');
    }
};
