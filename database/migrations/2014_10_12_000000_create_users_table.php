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
        Schema::create('user', function (Blueprint $t) {
            $t->id('id_user');
            $t->foreignId('id_toko')->nullable()->constrained('toko','id_toko')->restrictOnDelete();
            $t->string('nama', 100);
            $t->string('username', 50)->unique();
            $t->string('password');
            $t->enum('role', ['superadmin', 'admin', 'kasir']);
            $t->enum('status', ['aktif','nonaktif'])->default('aktif');
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user');
    }
};
