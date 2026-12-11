<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Toko;
use App\Models\User;
class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
      $toko = Toko::create([
            'kode_toko' => 'TK01',
            'nama_toko' => 'Minimarket Pusat',
        ]);

        User::create([
            
            'nama' => 'Administrator', 'username' => 'admin',
            'password' => 'admin12345', 'role' => 'admin',
        ]);

        User::create([
            'id_toko' => $toko->id_toko,
            'nama' => 'Kasir Satu', 'username' => 'kasir1',
            'password' => 'kasir12345', 'role' => 'kasir',
        ]);
    }
}
