<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $t) {
            $t->id('id_pegawai');
            $t->foreignId('id_toko')->constrained('toko', 'id_toko')->restrictOnDelete();
            $t->string('nama', 100);
            $t->string('jabatan', 50)->nullable();
            $t->string('no_hp', 20)->nullable();
            $t->decimal('gaji_pokok', 12, 2);
            $t->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $t->timestamps();

            $t->index(['id_toko', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
