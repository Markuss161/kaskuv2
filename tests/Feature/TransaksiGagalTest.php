<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\DataDasar;
use Tests\TestCase;

class TransaksiGagalTest extends TestCase
{
    use DataDasar, RefreshDatabase;

    private Produk $produk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataDasar();

        $this->produk = Produk::create([
            'kode_produk' => 'P001', 'nama_produk' => 'Beras 5kg',
            'id_kategori' => Kategori::create(['nama_kategori' => 'Umum'])->id_kategori,
            'harga_beli' => 6000, 'harga_jual' => 10000, 'satuan' => 'pcs', 'status' => 'aktif',
        ]);
        DB::table('stok_toko')->insert(['id_toko' => $this->a->id_toko, 'id_produk' => $this->produk->id_produk, 'stok' => 5, 'stok_minimum' => 0]);
    }

    private function jual(int $jumlah, int $bayar = 100000, int $diskon = 0)
    {
        return $this->actingAs($this->kasirA)->post(route('penjualan.store'), [
            'items' => [['id_produk' => $this->produk->id_produk, 'jumlah' => $jumlah]],
            'metode_bayar' => 'tunai', 'bayar' => $bayar, 'diskon' => $diskon,
        ]);
    }

    private function assertTidakAdaPenjualan(): void
    {
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseCount('detail_penjualan', 0);
        $this->assertDatabaseHas('stok_toko', ['id_toko' => $this->a->id_toko, 'stok' => 5]);
        $this->assertSaldo(0, $this->a);
    }

    public function test_penjualan_melebihi_stok_dibatalkan_seluruhnya(): void
    {
        $this->jual(6)->assertSessionHasErrors('stok');
        $this->assertTidakAdaPenjualan();
    }

    public function test_uang_bayar_kurang_ditolak(): void
    {
        $this->jual(2, 19999)->assertSessionHasErrors('bayar');
        $this->assertTidakAdaPenjualan();
    }

    public function test_diskon_melebihi_total_ditolak(): void
    {
        $this->jual(1, 10000, 10001)->assertSessionHasErrors('diskon');
        $this->assertTidakAdaPenjualan();
    }

    public function test_pencarian_menampilkan_stok_toko_kasir(): void
    {
        $this->actingAs($this->kasirA)->getJson(route('penjualan.cari', ['q' => 'Beras']))
            ->assertOk()->assertJsonPath('0.stok', 5);
    }

    public function test_pembelian_dengan_saldo_kurang_dibatalkan_seluruhnya(): void
    {
        $supplier = Supplier::create(['nama_supplier' => 'PT Maju', 'alamat' => '-', 'telepon' => '-']);

        $this->actingAs($this->adminA)->post(route('pembelian.store'), [
            'id_supplier' => $supplier->id_supplier, 'id_dompet' => $this->dompet($this->a)->id_dompet,
            'tanggal' => now()->toDateString(), 'no_faktur' => 'F-001',
            'items' => [['id_produk' => $this->produk->id_produk, 'jumlah' => 10, 'harga_beli' => 7000]],
        ])->assertSessionHasErrors('id_dompet');

        $this->assertDatabaseCount('pembelian', 0);
        $this->assertDatabaseCount('riwayat_stok', 0);
        $this->assertDatabaseHas('stok_toko', ['id_toko' => $this->a->id_toko, 'stok' => 5]);
        $this->assertEquals(6000, $this->produk->fresh()->harga_beli);
    }
}
