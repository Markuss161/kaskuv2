<?php

namespace Database\Seeders;

use App\Models\KategoriBiaya;
use Illuminate\Database\Seeder;

class KategoriBiayaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Listrik', 'Air', KategoriBiaya::SEWA] as $nama) {
            KategoriBiaya::firstOrCreate(['nama_kategori_biaya' => $nama]);
        }
    }
}
