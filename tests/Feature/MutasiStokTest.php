<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\Produk;
use App\Models\Toko;
use App\Models\User;
use App\Services\MutasiStokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MutasiStokTest extends TestCase
{
    use RefreshDatabase;

    private Toko $a;
    private Toko $b;
    private Toko $c;
    private User $owner;
    private User $adminA;
    private User $adminB;
    private User $adminC;
    private Produk $produk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Toko::create(['kode_toko' => 'TK01', 'nama_toko' => 'Toko A']);
        $this->b = Toko::create(['kode_toko' => 'TK02', 'nama_toko' => 'Toko B']);
        $this->c = Toko::create(['kode_toko' => 'TK03', 'nama_toko' => 'Toko C']);

        $this->owner  = User::create(['nama' => 'Pemilik', 'username' => 'owner', 'password' => 'rahasia123', 'role' => 'superadmin']);
        $this->adminA = $this->buatUser('adminA', 'admin', $this->a);
        $this->adminB = $this->buatUser('adminB', 'admin', $this->b);
        $this->adminC = $this->buatUser('adminC', 'admin', $this->c);

        $kategori = Kategori::create(['nama_kategori' => 'Umum']);
        $this->produk = Produk::create([
            'kode_produk' => 'P001', 'nama_produk' => 'Beras 5kg', 'id_kategori' => $kategori->id_kategori,
            'harga_beli' => 60000, 'harga_jual' => 70000, 'satuan' => 'pcs', 'status' => 'aktif',
        ]);

        // Toko A punya 10 pcs, toko B belum punya stok.
        DB::table('stok_toko')->insert(['id_toko' => $this->a->id_toko, 'id_produk' => $this->produk->id_produk, 'stok' => 10, 'stok_minimum' => 0]);
    }

    private function buatUser(string $username, string $role, ?Toko $toko): User
    {
        return User::create(['nama' => $username, 'username' => $username, 'password' => 'rahasia123',
            'role' => $role, 'id_toko' => $toko?->id_toko]);
    }

    private function stok(Toko $toko): int
    {
        return (int) DB::table('stok_toko')
            ->where('id_toko', $toko->id_toko)->where('id_produk', $this->produk->id_produk)->value('stok');
    }

    private function items(int $jumlah): array
    {
        return [['id_produk' => $this->produk->id_produk, 'jumlah' => $jumlah]];
    }

    /** Permintaan dari Admin B ke toko A, langsung lewat service. */
    private function ajukan(int $jumlah = 4): MutasiStok
    {
        return app(MutasiStokService::class)->buat(
            $this->adminB, $this->a->id_toko, $this->b->id_toko, $this->items($jumlah), 'Stok habis');
    }

    public function test_admin_mengajukan_permintaan_menunggu_dan_stok_tidak_berubah(): void
    {
        $this->actingAs($this->adminB)->post(route('mutasi.store'), [
            'id_toko_asal'   => $this->a->id_toko,
            'id_toko_tujuan' => $this->a->id_toko,      // dicoba dipalsukan: harus diabaikan
            'items'          => $this->items(4),
        ])->assertRedirect();

        $mutasi = MutasiStok::firstOrFail();
        $this->assertSame(MutasiStok::MENUNGGU, $mutasi->status);
        $this->assertSame($this->b->id_toko, (int) $mutasi->id_toko_tujuan);   // dipaksa toko admin
        $this->assertSame(10, $this->stok($this->a));
        $this->assertSame(0, $this->stok($this->b));
    }

    public function test_super_admin_menyetujui_dan_stok_berpindah(): void
    {
        $mutasi = $this->ajukan(4);

        $this->actingAs($this->owner)->post(route('mutasi.setujui', $mutasi))->assertRedirect();

        $mutasi->refresh();
        $this->assertSame(MutasiStok::DISETUJUI, $mutasi->status);
        $this->assertSame($this->owner->id_user, (int) $mutasi->id_user_penyetuju);
        $this->assertSame(6, $this->stok($this->a));
        $this->assertSame(4, $this->stok($this->b));

        $this->assertDatabaseHas('riwayat_stok', ['id_toko' => $this->a->id_toko, 'jenis' => 'mutasi_keluar', 'jumlah' => -4, 'referensi_id' => $mutasi->id_mutasi]);
        $this->assertDatabaseHas('riwayat_stok', ['id_toko' => $this->b->id_toko, 'jenis' => 'mutasi_masuk', 'jumlah' => 4, 'referensi_id' => $mutasi->id_mutasi]);
    }

    public function test_persetujuan_gagal_bila_stok_toko_asal_sudah_kurang(): void
    {
        $mutasi = $this->ajukan(8);

        // Stok terpakai (misalnya terjual) setelah permintaan diajukan.
        DB::table('stok_toko')->where('id_toko', $this->a->id_toko)->update(['stok' => 3]);

        $this->actingAs($this->owner)->post(route('mutasi.setujui', $mutasi))->assertSessionHasErrors('stok');

        $this->assertSame(MutasiStok::MENUNGGU, $mutasi->fresh()->status);
        $this->assertSame(3, $this->stok($this->a));
        $this->assertSame(0, $this->stok($this->b));
    }

    public function test_super_admin_inisiasi_langsung_disetujui(): void
    {
        $this->actingAs($this->owner)->post(route('mutasi.store'), [
            'id_toko_asal'   => $this->a->id_toko,
            'id_toko_tujuan' => $this->c->id_toko,
            'items'          => $this->items(10),
        ])->assertRedirect();

        $mutasi = MutasiStok::firstOrFail();
        $this->assertSame(MutasiStok::DISETUJUI, $mutasi->status);
        $this->assertSame(0, $this->stok($this->a));
        $this->assertSame(10, $this->stok($this->c));
    }

    public function test_inisiasi_ditolak_bila_stok_kurang_dan_tidak_ada_data_tersisa(): void
    {
        $this->actingAs($this->owner)->post(route('mutasi.store'), [
            'id_toko_asal'   => $this->a->id_toko,
            'id_toko_tujuan' => $this->b->id_toko,
            'items'          => $this->items(11),
        ])->assertSessionHasErrors('stok');

        $this->assertSame(0, MutasiStok::count());
        $this->assertSame(10, $this->stok($this->a));
    }

    public function test_toko_asal_dan_tujuan_harus_berbeda(): void
    {
        $this->actingAs($this->owner)->post(route('mutasi.store'), [
            'id_toko_asal'   => $this->a->id_toko,
            'id_toko_tujuan' => $this->a->id_toko,
            'items'          => $this->items(1),
        ])->assertSessionHasErrors();

        $this->assertSame(0, MutasiStok::count());
    }

    public function test_penolakan_wajib_beralasan_dan_stok_tidak_berubah(): void
    {
        $mutasi = $this->ajukan(4);

        $this->actingAs($this->owner)->post(route('mutasi.tolak', $mutasi), [])->assertSessionHasErrors('alasan_penolakan');
        $this->assertSame(MutasiStok::MENUNGGU, $mutasi->fresh()->status);

        $this->actingAs($this->owner)->post(route('mutasi.tolak', $mutasi), ['alasan_penolakan' => 'Stok dibutuhkan'])->assertRedirect();

        $mutasi->refresh();
        $this->assertSame(MutasiStok::DITOLAK, $mutasi->status);
        $this->assertSame('Stok dibutuhkan', $mutasi->alasan_penolakan);
        $this->assertSame(10, $this->stok($this->a));
        $this->assertSame(0, $this->stok($this->b));
    }

    public function test_permintaan_hanya_dapat_diproses_sekali(): void
    {
        $mutasi = $this->ajukan(4);

        $this->actingAs($this->owner)->post(route('mutasi.setujui', $mutasi))->assertRedirect();
        $this->actingAs($this->owner)->post(route('mutasi.setujui', $mutasi))->assertSessionHasErrors('status');

        $this->assertSame(6, $this->stok($this->a));
        $this->assertSame(4, $this->stok($this->b));
    }

    public function test_admin_tidak_dapat_menyetujui_atau_menolak(): void
    {
        $mutasi = $this->ajukan(4);

        $this->actingAs($this->adminA)->post(route('mutasi.setujui', $mutasi))->assertForbidden();
        $this->actingAs($this->adminB)->post(route('mutasi.tolak', $mutasi), ['alasan_penolakan' => 'x'])->assertForbidden();

        $this->assertSame(MutasiStok::MENUNGGU, $mutasi->fresh()->status);
        $this->assertSame(10, $this->stok($this->a));
    }

    public function test_admin_hanya_melihat_mutasi_yang_melibatkan_tokonya(): void
    {
        $mutasi = $this->ajukan(4);                       // A -> B

        $this->actingAs($this->adminA)->get(route('mutasi.show', $mutasi))->assertOk();
        $this->actingAs($this->adminB)->get(route('mutasi.show', $mutasi))->assertOk();
        $this->actingAs($this->adminC)->get(route('mutasi.show', $mutasi))->assertForbidden();

        $this->actingAs($this->adminC)->get(route('mutasi.index'))->assertOk()->assertDontSee($mutasi->no_mutasi);
    }

    public function test_kasir_tidak_dapat_mengakses_mutasi_stok(): void
    {
        $kasir = $this->buatUser('kasirA', 'kasir', $this->a);

        $this->actingAs($kasir)->get(route('mutasi.index'))->assertForbidden();
        $this->actingAs($kasir)->get(route('mutasi.create'))->assertForbidden();
    }

    public function test_mutasi_tidak_mempengaruhi_saldo_dompet(): void
    {
        $mutasi = $this->ajukan(4);
        $this->actingAs($this->owner)->post(route('mutasi.setujui', $mutasi))->assertRedirect();

        $this->assertSame(0, DB::table('transaksi_dompet')->count());
        $this->assertEquals(0, DB::table('dompet')->sum('saldo'));
    }

    public function test_halaman_form_dan_detail_tampil_untuk_admin_dan_super_admin(): void
    {
        $mutasi = $this->ajukan(4);

        $this->actingAs($this->adminB)->get(route('mutasi.create'))
            ->assertOk()->assertSee('Ajukan Permintaan')->assertSee('Toko A')->assertDontSee('name="id_toko_tujuan"', false);

        $this->actingAs($this->owner)->get(route('mutasi.create'))
            ->assertOk()->assertSee('name="id_toko_tujuan"', false);

        $this->actingAs($this->owner)->get(route('mutasi.show', $mutasi))
            ->assertOk()->assertSee('Setujui')->assertSee('Beras 5kg');

        // Admin tidak melihat tombol persetujuan.
        $this->actingAs($this->adminB)->get(route('mutasi.show', $mutasi))
            ->assertOk()->assertDontSee('Alasan penolakan (wajib)');
    }

    public function test_dashboard_super_admin_menampilkan_jumlah_mutasi_menunggu(): void
    {
        $this->ajukan(1);
        $this->ajukan(2);

        $this->actingAs($this->owner)->get(route('dashboard'))
            ->assertOk()->assertSee('Mutasi stok menunggu');
    }
}
