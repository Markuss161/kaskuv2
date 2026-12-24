<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\DataDasar;
use Tests\TestCase;

class DompetTest extends TestCase
{
    use DataDasar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataDasar();
    }

    private function sesuaikan(string $arah, int $jumlah, string $keterangan = 'Koreksi')
    {
        return $this->actingAs($this->owner)->post(route('dompet.sesuaikan', $this->dompet($this->a)),
            compact('arah', 'jumlah', 'keterangan'));
    }

    public function test_super_admin_menambah_dan_mengurangi_saldo(): void
    {
        $this->sesuaikan('tambah', 100000)->assertSessionHasNoErrors();
        $this->sesuaikan('kurangi', 30000)->assertSessionHasNoErrors();

        $this->assertSaldo(70000, $this->a);
        $this->assertDatabaseCount('transaksi_dompet', 2);
    }

    public function test_saldo_tidak_boleh_negatif(): void
    {
        $this->sesuaikan('kurangi', 1)->assertSessionHasErrors('jumlah');

        $this->assertSaldo(0, $this->a);
        $this->assertDatabaseCount('transaksi_dompet', 0);
    }

    public function test_jumlah_nol_dan_keterangan_kosong_ditolak(): void
    {
        $this->sesuaikan('tambah', 0, '')->assertSessionHasErrors(['jumlah', 'keterangan']);
        $this->assertDatabaseCount('transaksi_dompet', 0);
    }

    public function test_admin_dan_kasir_tidak_boleh_menyesuaikan_saldo(): void
    {
        foreach ([$this->adminA, $this->kasirA] as $user) {
            $this->actingAs($user)->post(route('dompet.sesuaikan', $this->dompet($this->a)),
                ['arah' => 'tambah', 'jumlah' => 5000, 'keterangan' => 'x'])->assertForbidden();
        }
        $this->assertSaldo(0, $this->a);
    }

    public function test_admin_hanya_melihat_dompet_tokonya_walau_parameter_dipalsukan(): void
    {
        $this->actingAs($this->adminA)->get(route('dompet.index', ['toko' => $this->b->id_toko]))
            ->assertOk()
            ->assertViewHas('dompet', fn ($d) => $d->pluck('id_toko')->unique()->values()->all() === [$this->a->id_toko]);
    }

    public function test_kasir_tidak_dapat_membuka_dompet(): void
    {
        $this->actingAs($this->kasirA)->get(route('dompet.index'))->assertForbidden();
    }
}
