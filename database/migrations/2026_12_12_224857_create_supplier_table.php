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
    Schema::create('supplier', function (Blueprint $t) {
        $t->id('id_supplier');
        $t->string('nama_supplier', 120);
        $t->string('alamat', 255)->nullable();
        $t->string('telepon', 20)->nullable();
        $t->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('supplier');
}
};
