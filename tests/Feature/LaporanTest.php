<?php

namespace Tests\Feature;

use App\Models\Dompet;
use App\Models\KategoriBiaya;
use App\Models\Kategori;
use App\Models\Pegawai;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\Toko;
use App\Models\User;
use App\Services\DompetService;
use App\Services\LaporanService;
use Carbon\Carbon;
use Database\Seeders\KategoriBiayaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Data uang dibuat lewat alur aplikasi yang asli (jual, beli, bayar biaya, bayar gaji), lalu
 * laporan dibandingkan dengan hitungan manual dan dengan saldo dompet yang sebenarnya.
 *
 * Skenario (semua pada 10 Des 2026, saldo awal diberi 1 Des 2026):
 *  Toko A: jual 3 pcs tunai (30.000) + 2 pcs non-tunai diskon 1.000 (19.000); HPP 5 x 6.000 = 30.000
 *          beli 10 pcs @6.000 (60.000, tunai); biaya listrik 100.000; gaji 200.000
 *          -> pendapatan 49.000, laba kotor 19.000, biaya 300.000, laba bersih -281.000
 *  Toko B: jual 1 pcs tunai (10.000); HPP 6.000 -> laba bersih 4.000
 */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private Toko $a;
    private Toko $b;
    private User $owner;
    private User $adminA;
    private User $kasirA;
    private User $kasirB;
    private Produk $produk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KategoriBiayaSeeder::class);
        Dompet::pastikanSuperadmin();

        $this->a = Toko::create(['kode_toko' => 'TK01', 'nama_toko' => 'Toko A']);
        $this->b = Toko::create(['kode_toko' => 'TK02', 'nama_toko' => 'Toko B']);

        $this->owner  = $this->user('owner', 'superadmin', null);
        $this->adminA = $this->user('adminA', 'admin', $this->a);
        $this->kasirA = $this->user('kasirA', 'kasir', $this->a);
        $this->kasirB = $this->user('kasirB', 'kasir', $this->b);

        $kategori = Kategori::create(['nama_kategori' => 'Umum']);
        $this->produk = Produk::create([
            'kode_produk' => 'P001', 'nama_produk' => 'Beras 5kg', 'id_kategori' => $kategori->id_kategori,
            'harga_beli' => 6000, 'harga_jual' => 10000, 'satuan' => 'pcs', 'status' => 'aktif',
        ]);

        foreach ([$this->a, $this->b] as $t) {
            DB::table('stok_toko')->insert(['id_toko' => $t->id_toko, 'id_produk' => $this->produk->id_produk, 'stok' => 20, 'stok_minimum' => 0]);
        }

        $this->skenario();
    }

    // ------------------------------------------------------------------ data

    private function user(string $nama, string $role, ?Toko $toko): User
    {
        return User::create(['nama' => $nama, 'username' => $nama, 'password' => 'rahasia123',
            'role' => $role, 'id_toko' => $toko?->id_toko]);
    }

    private function dompet(Toko $toko, string $jenis): Dompet
    {
        return Dompet::where('id_toko', $toko->id_toko)->where('jenis', $jenis)->firstOrFail();
    }

    private function skenario(): void
    {
        // 1 Des: saldo awal dompet tunai toko A.
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
        app(DompetService::class)->sesuaikan($this->dompet($this->a, 'tunai')->id_dompet, 5000000, 'Saldo awal', $this->owner->id_user);

        // 10 Des: transaksi.
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));

        $this->actingAs($this->kasirA)->post(route('penjualan.store'), [
            'items' => [['id_produk' => $this->produk->id_produk, 'jumlah' => 3]],
            'metode_bayar' => 'tunai', 'bayar' => 50000, 'diskon' => 0,
        ])->assertRedirect();

        $this->actingAs($this->kasirA)->post(route('penjualan.store'), [
            'items' => [['id_produk' => $this->produk->id_produk, 'jumlah' => 2]],
            'metode_bayar' => 'nontunai', 'diskon' => 1000,
        ])->assertRedirect();

        $this->actingAs($this->kasirB)->post(route('penjualan.store'), [
            'items' => [['id_produk' => $this->produk->id_produk, 'jumlah' => 1]],
            'metode_bayar' => 'tunai', 'bayar' => 10000, 'diskon' => 0,
        ])->assertRedirect();

        $supplier = Supplier::create(['nama_supplier' => 'PT Maju', 'alamat' => '-', 'telepon' => '-']);
        $tunaiA   = $this->dompet($this->a, 'tunai')->id_dompet;

        $this->actingAs($this->adminA)->post(route('pembelian.store'), [
            'id_supplier' => $supplier->id_supplier, 'id_dompet' => $tunaiA,
            'tanggal' => '2026-12-10', 'no_faktur' => 'F-001',
            'items' => [['id_produk' => $this->produk->id_produk, 'jumlah' => 10, 'harga_beli' => 6000]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->adminA)->post(route('biaya.store'), [
            'id_kategori_biaya' => KategoriBiaya::where('nama_kategori_biaya', 'Listrik')->value('id_kategori_biaya'),
            'periode_bulan' => 12, 'periode_tahun' => 2026, 'jumlah' => 100000,
            'id_dompet' => $tunaiA, 'tanggal_bayar' => '2026-12-10',
        ])->assertSessionHasNoErrors();

        $pegawai = Pegawai::create(['id_toko' => $this->a->id_toko, 'nama' => 'Budi', 'jabatan' => 'Kasir',
            'gaji_pokok' => 200000, 'status' => 'aktif']);

        $this->actingAs($this->adminA)->post(route('gaji.store'), [
            'periode_bulan' => 12, 'periode_tahun' => 2026, 'id_pegawai' => $pegawai->id_pegawai,
            'id_dompet' => $tunaiA, 'tanggal_bayar' => '2026-12-10',
        ])->assertSessionHasNoErrors();
    }

    private function dari(): Carbon   { return Carbon::parse('2026-12-05'); }
    private function sampai(): Carbon { return Carbon::parse('2026-12-31'); }

    // ------------------------------------------------------------- laba rugi

    public function test_laba_rugi_per_toko_dan_total_sesuai_hitungan_manual(): void
    {
        $lr = app(LaporanService::class)->labaRugi([$this->a->id_toko, $this->b->id_toko], $this->dari(), $this->sampai());

        $a = $lr['data'][$this->a->id_toko];
        $this->assertEquals(49000, $a['pendapatan']);
        $this->assertEquals(30000, $a['hpp']);
        $this->assertEquals(19000, $a['laba_kotor']);
        $this->assertEquals(100000, $a['biaya']['Listrik']);
        $this->assertEquals(0, $a['biaya']['Air']);
        $this->assertEquals(200000, $a['gaji']);
        $this->assertEquals(300000, $a['total_biaya']);
        $this->assertEquals(-281000, $a['laba_bersih']);

        $b = $lr['data'][$this->b->id_toko];
        $this->assertEquals(10000, $b['pendapatan']);
        $this->assertEquals(6000, $b['hpp']);
        $this->assertEquals(4000, $b['laba_bersih']);

        $this->assertEquals(59000, $lr['total']['pendapatan']);
        $this->assertEquals(36000, $lr['total']['hpp']);
        $this->assertEquals(300000, $lr['total']['total_biaya']);
        $this->assertEquals(-277000, $lr['total']['laba_bersih']);
    }

    public function test_pembelian_barang_tidak_masuk_biaya_laba_rugi(): void
    {
        $lr = app(LaporanService::class)->labaRugi([$this->a->id_toko], $this->dari(), $this->sampai());

        // Pembelian 60.000 tidak ikut: total biaya hanya listrik + gaji.
        $this->assertEquals(300000, $lr['total']['total_biaya']);
    }

    public function test_hpp_memakai_harga_beli_saat_transaksi_bukan_harga_terbaru(): void
    {
        $this->produk->update(['harga_beli' => 9999]);   // harga naik setelah penjualan

        $lr = app(LaporanService::class)->labaRugi([$this->a->id_toko], $this->dari(), $this->sampai());

        $this->assertEquals(30000, $lr['total']['hpp']);
    }

    public function test_periode_di_luar_transaksi_menghasilkan_nol(): void
    {
        $lr = app(LaporanService::class)->labaRugi([$this->a->id_toko, $this->b->id_toko],
            Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));

        $this->assertEquals(0, $lr['total']['pendapatan']);
        $this->assertEquals(0, $lr['total']['total_biaya']);
        $this->assertEquals(0, $lr['total']['laba_bersih']);
    }

    public function test_batas_tanggal_bersifat_inklusif(): void
    {
        $lr = app(LaporanService::class)->labaRugi([$this->a->id_toko],
            Carbon::parse('2026-12-10'), Carbon::parse('2026-12-10'));

        $this->assertEquals(49000, $lr['total']['pendapatan']);
        $this->assertEquals(300000, $lr['total']['total_biaya']);
    }

    // -------------------------------------------------------------- arus kas

    public function test_arus_kas_cocok_dengan_saldo_dompet_sebenarnya(): void
    {
        $dompet = Dompet::with('toko')->where('id_toko', $this->a->id_toko)->get();
        $ak = app(LaporanService::class)->arusKas($dompet, $this->dari(), $this->sampai());

        $tunai = collect($ak['dompet'])->firstWhere('nama', 'Tunai - Toko A');
        $this->assertEquals(5000000, $tunai['awal']);               // penyesuaian 1 Des
        $this->assertEquals(30000, $tunai['masuk']);                // penjualan tunai
        $this->assertEquals(360000, $tunai['keluar']);              // beli 60.000 + biaya 100.000 + gaji 200.000
        $this->assertEquals(4670000, $tunai['akhir']);

        $non = collect($ak['dompet'])->firstWhere('nama', 'Non-tunai - Toko A');
        $this->assertEquals(0, $non['awal']);
        $this->assertEquals(19000, $non['masuk']);
        $this->assertEquals(19000, $non['akhir']);

        // Saldo akhir laporan harus sama dengan saldo dompet di database.
        foreach ($dompet as $d) {
            $baris = collect($ak['dompet'])->firstWhere('nama', $d->nama);
            $this->assertEquals((float) $d->fresh()->saldo, $baris['akhir'], "Saldo akhir {$d->nama}");
        }

        $this->assertEquals(30000 + 19000, $ak['masuk']['Penjualan'] ?? 0);
        $this->assertEquals(60000, $ak['keluar']['Pembelian']);
        $this->assertEquals(100000, $ak['keluar']['Biaya operasional']);
        $this->assertEquals(200000, $ak['keluar']['Gaji']);
    }

    public function test_saldo_awal_periode_berikutnya_adalah_saldo_akhir_sebelumnya(): void
    {
        $dompet = Dompet::with('toko')->where('id_toko', $this->a->id_toko)->get();
        $ak = app(LaporanService::class)->arusKas($dompet, Carbon::parse('2026-12-11'), Carbon::parse('2026-12-31'));

        $tunai = collect($ak['dompet'])->firstWhere('nama', 'Tunai - Toko A');
        $this->assertEquals(4670000, $tunai['awal']);
        $this->assertEquals(0, $tunai['masuk']);
        $this->assertEquals(0, $tunai['keluar']);
        $this->assertEquals(4670000, $tunai['akhir']);
    }

    public function test_penyesuaian_dan_pembatalan_tampil_di_arus_kas(): void
    {
        $this->actingAs($this->adminA)->delete(route('biaya.destroy', \App\Models\BiayaOperasional::firstOrFail()))->assertRedirect();

        $dompet = Dompet::with('toko')->where('id_toko', $this->a->id_toko)->get();
        $ak = app(LaporanService::class)->arusKas($dompet, $this->dari(), $this->sampai());

        // Biaya dihapus: uang kembali (Pembatalan) dan biaya tidak lagi masuk laba rugi.
        $this->assertEquals(100000, $ak['masuk']['Pembatalan']);
        $lr = app(LaporanService::class)->labaRugi([$this->a->id_toko], $this->dari(), $this->sampai());
        $this->assertEquals(200000, $lr['total']['total_biaya']);
    }

    public function test_laporan_penjualan_pembelian_dan_biaya_menghormati_rentang_tanggal(): void
    {
        $ids = [$this->a->id_toko, $this->b->id_toko];
        $svc = app(LaporanService::class);

        foreach ([[Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30')],
                  [Carbon::parse('2026-12-11'), Carbon::parse('2026-12-31')]] as [$dari, $sampai]) {
            $penjualan = $svc->penjualan($ids, $dari, $sampai);
            $this->assertSame(0, $penjualan['ringkasan']['jumlah']);
            $this->assertEquals(0, $penjualan['ringkasan']['total']);
            $this->assertCount(0, $penjualan['harian']);

            $pembelian = $svc->pembelian($ids, $dari, $sampai);
            $this->assertCount(0, $pembelian['baris']);
            $this->assertEquals(0, $pembelian['total']);

            $biaya = $svc->biaya($ids, $dari, $sampai);
            $this->assertCount(0, $biaya['operasional']);
            $this->assertCount(0, $biaya['gaji']);
            $this->assertEquals(0, $biaya['total']);
        }

        // Dan di dalam rentang, angkanya sesuai.
        $biaya = $svc->biaya([$this->a->id_toko], $this->dari(), $this->sampai());
        $this->assertEquals(100000, $biaya['ringkasan']['Listrik']);
        $this->assertEquals(200000, $biaya['ringkasan']['Gaji pegawai']);
        $this->assertEquals(300000, $biaya['total']);

        $penjualan = $svc->penjualan([$this->a->id_toko], $this->dari(), $this->sampai());
        $this->assertSame(2, $penjualan['ringkasan']['jumlah']);
        $this->assertEquals(30000, $penjualan['ringkasan']['tunai']);
        $this->assertEquals(19000, $penjualan['ringkasan']['nontunai']);
        $this->assertEquals(1000, $penjualan['ringkasan']['diskon']);
        $this->assertEquals(50000, $penjualan['ringkasan']['kotor']);   // 49.000 + diskon 1.000
    }

    // ------------------------------------------------------------ halaman web

    public function test_halaman_laba_rugi_super_admin_menampilkan_kolom_per_toko_dan_total(): void
    {
        $this->actingAs($this->owner)->get(route('laporan.laba-rugi', ['dari' => '2026-12-05', 'sampai' => '2026-12-31']))
            ->assertOk()
            ->assertSee('Toko A')->assertSee('Toko B')->assertSee('Total')
            ->assertSee('-Rp 281.000')->assertSee('Rp 4.000')->assertSee('-Rp 277.000');
    }

    public function test_laporan_index_mengarah_ke_laba_rugi(): void
    {
        $this->actingAs($this->owner)->get(route('laporan.index'))->assertRedirect(route('laporan.laba-rugi'));
    }

    public function test_halaman_laporan_lain_tampil(): void
    {
        $q = ['dari' => '2026-12-05', 'sampai' => '2026-12-31', 'toko' => $this->a->id_toko];

        $this->actingAs($this->owner)->get(route('laporan.penjualan', $q))
            ->assertOk()->assertSee('Rp 49.000')->assertSee('Rp 30.000')->assertSee('Rp 19.000');

        $this->actingAs($this->owner)->get(route('laporan.pembelian', $q))
            ->assertOk()->assertSee('F-001')->assertSee('PT Maju')->assertSee('Rp 60.000');

        $this->actingAs($this->owner)->get(route('laporan.biaya', $q))
            ->assertOk()->assertSee('Listrik')->assertSee('Budi')->assertSee('Rp 300.000');

        $this->actingAs($this->owner)->get(route('laporan.arus-kas', $q))
            ->assertOk()->assertSee('Tunai - Toko A')->assertSee('Rp 4.670.000');
    }

    public function test_arus_kas_dompet_super_admin(): void
    {
        $this->actingAs($this->owner)->get(route('laporan.arus-kas', ['toko' => 'pribadi']))
            ->assertOk()->assertSee('Tunai - Super Admin');
    }

    // ----------------------------------------------------------- hak akses

    public function test_admin_hanya_melihat_tokonya_walau_parameter_toko_dipalsukan(): void
    {
        $q = ['dari' => '2026-12-05', 'sampai' => '2026-12-31', 'toko' => $this->b->id_toko];

        $this->actingAs($this->adminA)->get(route('laporan.laba-rugi', $q))
            ->assertOk()->assertSee('-Rp 281.000')->assertDontSee('Toko B')->assertDontSee('Rp 4.000');

        $this->actingAs($this->adminA)->get(route('laporan.penjualan', $q))
            ->assertOk()->assertSee('Rp 49.000')->assertDontSee('Rp 10.000');
    }

    public function test_admin_tidak_dapat_melihat_dompet_super_admin(): void
    {
        $this->actingAs($this->adminA)->get(route('laporan.arus-kas', ['toko' => 'pribadi']))
            ->assertOk()->assertSee('Tunai - Toko A')->assertDontSee('Super Admin');
    }

    public function test_kasir_tidak_dapat_membuka_laporan(): void
    {
        foreach (['laporan.index', 'laporan.penjualan', 'laporan.laba-rugi', 'laporan.arus-kas'] as $rute) {
            $this->actingAs($this->kasirA)->get(route($rute))->assertForbidden();
        }
    }

    public function test_pilihan_dompet_super_admin_ditolak_di_laporan_selain_arus_kas(): void
    {
        $this->actingAs($this->owner)->get(route('laporan.laba-rugi', ['toko' => 'pribadi']))
            ->assertSessionHasErrors('toko');
    }

    public function test_tanggal_akhir_sebelum_tanggal_mulai_ditolak(): void
    {
        $this->actingAs($this->owner)->get(route('laporan.laba-rugi', ['dari' => '2026-12-31', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');
    }
}
