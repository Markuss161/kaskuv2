<?php

namespace Tests\Feature;

use App\Models\TransferDompet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\DataDasar;
use Tests\TestCase;

class TransferDompetTest extends TestCase
{
    use DataDasar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataDasar();
        $this->isiSaldo($this->a, 100000);
    }

    private function kirim($user, $asal, $tujuan, int $jumlah)
    {
        return $this->actingAs($user)->post(route('transfer.store'), [
            'id_dompet_asal' => $asal->id_dompet, 'id_dompet_tujuan' => $tujuan->id_dompet, 'jumlah' => $jumlah,
        ]);
    }

    private function setoran(int $jumlah = 40000): TransferDompet
    {
        $this->kirim($this->adminA, $this->dompet($this->a), $this->dompet(null), $jumlah)->assertSessionHasNoErrors();

        return TransferDompet::firstOrFail();
    }

    public function test_transfer_antar_dompet_toko_sendiri_langsung_berhasil(): void
    {
        $this->kirim($this->adminA, $this->dompet($this->a), $this->dompet($this->a, 'nontunai'), 25000)->assertRedirect();

        $this->assertSame(TransferDompet::DISETUJUI, TransferDompet::firstOrFail()->status);
        $this->assertSaldo(75000, $this->a);
        $this->assertSaldo(25000, $this->a, 'nontunai');
    }

    public function test_setoran_menunggu_lalu_saldo_pindah_setelah_disetujui(): void
    {
        $t = $this->setoran();
        $this->assertSame(TransferDompet::MENUNGGU, $t->status);
        $this->assertSaldo(100000, $this->a);
        $this->assertSaldo(0, null);

        $this->actingAs($this->owner)->post(route('transfer.setujui', $t))->assertSessionHasNoErrors();

        $this->assertSame(TransferDompet::DISETUJUI, $t->fresh()->status);
        $this->assertSaldo(60000, $this->a);
        $this->assertSaldo(40000, null);
    }

    public function test_setoran_tidak_dapat_disetujui_dua_kali(): void
    {
        $t = $this->setoran();
        $this->actingAs($this->owner)->post(route('transfer.setujui', $t));
        $this->actingAs($this->owner)->post(route('transfer.setujui', $t))->assertSessionHasErrors('status');

        $this->assertSaldo(60000, $this->a);
        $this->assertSaldo(40000, null);
    }

    public function test_persetujuan_gagal_bila_saldo_sudah_terpakai(): void
    {
        $t = $this->setoran(80000);
        $this->kirim($this->adminA, $this->dompet($this->a), $this->dompet($this->a, 'nontunai'), 50000);

        $this->actingAs($this->owner)->post(route('transfer.setujui', $t))->assertSessionHasErrors('saldo');

        $this->assertSame(TransferDompet::MENUNGGU, $t->fresh()->status);
        $this->assertSaldo(50000, $this->a);
        $this->assertSaldo(0, null);
    }

    public function test_penolakan_wajib_beralasan_dan_saldo_tetap(): void
    {
        $t = $this->setoran();
        $this->actingAs($this->owner)->post(route('transfer.tolak', $t))->assertSessionHasErrors('alasan_penolakan');
        $this->actingAs($this->owner)->post(route('transfer.tolak', $t), ['alasan_penolakan' => 'Salah'])->assertSessionHasNoErrors();

        $this->assertSame(TransferDompet::DITOLAK, $t->fresh()->status);
        $this->assertSaldo(100000, $this->a);
    }

    public function test_saldo_kurang_tidak_menyisakan_data(): void
    {
        foreach ([$this->dompet($this->a, 'nontunai'), $this->dompet(null)] as $tujuan) {
            $this->kirim($this->adminA, $this->dompet($this->a), $tujuan, 100001)->assertSessionHasErrors('jumlah');
        }

        $this->assertDatabaseCount('transfer_dompet', 0);
        $this->assertSaldo(100000, $this->a);
    }

    public function test_admin_tidak_boleh_ke_toko_lain_atau_dari_dompet_toko_lain(): void
    {
        $this->kirim($this->adminA, $this->dompet($this->a), $this->dompet($this->b), 1000)->assertForbidden();
        $this->kirim($this->adminB, $this->dompet($this->a), $this->dompet($this->b), 1000)->assertForbidden();

        $this->assertDatabaseCount('transfer_dompet', 0);
        $this->assertSaldo(100000, $this->a);
    }

    public function test_hak_akses_persetujuan_dan_detail(): void
    {
        $t = $this->setoran();

        $this->actingAs($this->adminA)->post(route('transfer.setujui', $t))->assertForbidden();
        $this->actingAs($this->adminB)->get(route('transfer.show', $t))->assertForbidden();
        $this->actingAs($this->kasirA)->get(route('transfer.index'))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('transfer.show', $t))->assertOk();
    }
}
