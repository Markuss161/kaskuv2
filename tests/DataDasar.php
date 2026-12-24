<?php

namespace Tests;

use App\Models\Dompet;
use App\Models\Toko;
use App\Models\User;
use App\Services\DompetService;

/** Dua toko, satu Super Admin, admin dan kasir, beserta dompetnya. */
trait DataDasar
{
    protected Toko $a;
    protected Toko $b;
    protected User $owner;
    protected User $adminA;
    protected User $adminB;
    protected User $kasirA;

    protected function siapkanDataDasar(): void
    {
        Dompet::pastikanSuperadmin();
        $this->a = Toko::create(['kode_toko' => 'TK01', 'nama_toko' => 'Toko A']);
        $this->b = Toko::create(['kode_toko' => 'TK02', 'nama_toko' => 'Toko B']);
        Dompet::buatUntukToko($this->a->id_toko);
        Dompet::buatUntukToko($this->b->id_toko);

        $this->owner  = $this->buatUser('owner', 'superadmin');
        $this->adminA = $this->buatUser('adminA', 'admin', $this->a);
        $this->adminB = $this->buatUser('adminB', 'admin', $this->b);
        $this->kasirA = $this->buatUser('kasirA', 'kasir', $this->a);
    }

    protected function buatUser(string $nama, string $role, ?Toko $toko = null): User
    {
        return User::create(['nama' => $nama, 'username' => $nama, 'password' => 'rahasia123',
            'role' => $role, 'id_toko' => $toko?->id_toko]);
    }

    protected function dompet(?Toko $toko, string $jenis = 'tunai'): Dompet
    {
        return Dompet::where('id_toko', $toko?->id_toko)->where('jenis', $jenis)->firstOrFail();
    }

    protected function isiSaldo(?Toko $toko, int $jumlah): void
    {
        app(DompetService::class)->sesuaikan($this->dompet($toko)->id_dompet, $jumlah, 'Saldo awal', $this->owner->id_user);
    }

    protected function assertSaldo(int $harapan, ?Toko $toko, string $jenis = 'tunai'): void
    {
        $this->assertEquals($harapan, (float) $this->dompet($toko, $jenis)->saldo);
    }
}
