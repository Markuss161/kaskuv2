<?php

namespace Database\Seeders;

use App\Models\Toko;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $tk1 = Toko::create(['kode_toko' => 'TK01', 'nama_toko' => 'Minimarket Pusat']);
        $tk2 = Toko::create(['kode_toko' => 'TK02', 'nama_toko' => 'Minimarket Cabang']);

        // Password di-hash otomatis oleh cast 'hashed'. Ganti sebelum deploy.
        User::create(['nama' => 'Pemilik', 'username' => 'owner',
            'password' => 'owner12345', 'role' => 'superadmin']);

        User::create(['id_toko' => $tk1->id_toko, 'nama' => 'Admin Pusat', 'username' => 'admin1',
            'password' => 'admin12345', 'role' => 'admin']);
        User::create(['id_toko' => $tk2->id_toko, 'nama' => 'Admin Cabang', 'username' => 'admin2',
            'password' => 'admin12345', 'role' => 'admin']);

        User::create(['id_toko' => $tk1->id_toko, 'nama' => 'Kasir Satu', 'username' => 'kasir1',
            'password' => 'kasir12345', 'role' => 'kasir']);
        User::create(['id_toko' => $tk2->id_toko, 'nama' => 'Kasir Dua', 'username' => 'kasir2',
            'password' => 'kasir12345', 'role' => 'kasir']);
    }
}
