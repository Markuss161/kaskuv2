<?php

namespace Database\Seeders;

use App\Models\Dompet;
use App\Models\Toko;
use App\Models\TransaksiDompet;
use App\Models\User;
use App\Services\DompetService;
use Illuminate\Database\Seeder;

/**
 * Pastikan semua dompet ada, lalu isi saldo awal DEMO lewat penyesuaian saldo
 * (tercatat di riwayat). Hapus pemanggilan seeder ini dari DatabaseSeeder untuk produksi.
 */
class DompetSeeder extends Seeder
{
    public function run(DompetService $dompet): void
    {
        Dompet::pastikanSuperadmin();
        Toko::pluck('id_toko')->each(fn ($id) => Dompet::buatUntukToko($id));

        $owner = User::where('role', 'superadmin')->first();
        if (! $owner) {
            return;
        }

        $saldoAwal = [
            Dompet::TUNAI    => 5_000_000,
            Dompet::NONTUNAI => 2_000_000,
        ];

        foreach (Dompet::whereNotNull('id_toko')->get() as $d) {
            // Hanya dompet yang belum pernah dipakai, supaya db:seed ulang tidak menggandakan saldo.
            if (! TransaksiDompet::where('id_dompet', $d->id_dompet)->exists()) {
                $dompet->sesuaikan($d->id_dompet, $saldoAwal[$d->jenis], 'Saldo awal (data demo)', $owner->id_user);
            }
        }
    }
}
