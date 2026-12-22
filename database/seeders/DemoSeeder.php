<?php

namespace Database\Seeders;

use App\Models\BiayaOperasional;
use App\Models\DetailPembelian;
use App\Models\DetailPenjualan;
use App\Models\Dompet;
use App\Models\Kategori;
use App\Models\KategoriBiaya;
use App\Models\Pegawai;
use App\Models\Pembelian;
use App\Models\Penggajian;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\StokToko;
use App\Models\Supplier;
use App\Models\Toko;
use App\Models\User;
use App\Services\DompetService;
use App\Services\MutasiStokService;
use App\Services\StokService;
use App\Services\TransferDompetService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh (DEMO) untuk mencoba semua fitur, 14 hari terakhir sampai hari ini.
 *
 * Jalankan SETELAH db:seed biasa:   php artisan db:seed --class=DemoSeeder
 * Semua transaksi dibuat lewat service yang sama dengan aplikasi, jadi stok, riwayat, dan saldo dompet konsisten.
 * Aman dijalankan ulang: bila produk sudah ada, seeder ini tidak melakukan apa-apa.
 */
class DemoSeeder extends Seeder
{
    private const HARI = 14;

    private StokService $stok;
    private DompetService $dompet;

    private array $pembelianKe = [];

    /** Tanggal hari ini yang asli; disimpan di awal karena today()/now() ikut berubah saat jam diubah. */
    private Carbon $hariIni;

    public function run(StokService $stok, DompetService $dompet, TransferDompetService $transfer, MutasiStokService $mutasi): void
    {
        $this->stok   = $stok;
        $this->dompet = $dompet;

        if (Produk::exists()) {
            $this->command?->warn('Data produk sudah ada, DemoSeeder dilewati.');

            return;
        }

        $owner = User::where('username', 'owner')->firstOrFail();
        $admin = [1 => User::where('username', 'admin1')->firstOrFail(), 2 => User::where('username', 'admin2')->firstOrFail()];
        $kasir = [1 => User::where('username', 'kasir1')->firstOrFail(), 2 => User::where('username', 'kasir2')->firstOrFail()];
        $toko  = [1 => Toko::where('kode_toko', 'TK01')->firstOrFail(), 2 => Toko::where('kode_toko', 'TK02')->firstOrFail()];

        $this->hariIni = Carbon::now()->startOfDay();

        mt_srand(2026);   // acak tetap: hasilnya sama setiap kali dijalankan

        $this->dataMaster($toko);
        $produk   = Produk::orderBy('id_produk')->get();
        $supplier = Supplier::orderBy('id_supplier')->get();

        $hariPertama = $this->hariIni->copy()->subDays(self::HARI - 1);

        // ---- Hari 1: modal tambahan, pembelian awal, pegawai
        $this->pada($hariPertama->copy()->setTime(8, 0));
        foreach (Dompet::whereNotNull('id_toko')->where('jenis', Dompet::TUNAI)->get() as $d) {
            $this->dompet->sesuaikan($d->id_dompet, 25_000_000, 'Tambahan modal (data demo)', $owner->id_user);
        }
        foreach ([1 => 150, 2 => 70] as $idToko => $banyak) {
            $this->pembelian($admin[$idToko], $toko[$idToko], $supplier[($idToko - 1) % $supplier->count()], $produk, $banyak, Dompet::TUNAI);
        }
        $this->pegawai($toko);
        $this->stokMinimum();

        // ---- Hari 1 s.d. hari ini: penjualan harian
        for ($i = self::HARI - 1; $i >= 0; $i--) {
            $hari = $this->hariIni->copy()->subDays($i);

            foreach ([1 => [10, 14], 2 => [5, 8]] as $idToko => [$min, $maks]) {
                $banyak = mt_rand($min, $maks);
                for ($n = 0; $n < $banyak; $n++) {
                    $this->pada($hari->copy()->setTime(mt_rand(8, 20), mt_rand(0, 59)));
                    $this->penjualan($kasir[$idToko], $toko[$idToko], $produk);
                }
            }

            // Pembelian ulang di tengah periode agar stok tidak habis.
            if ($i === 7) {
                $this->pada($hari->copy()->setTime(9, 30));
                $this->pembelian($admin[1], $toko[1], $supplier[1], $produk->take(6), 40, Dompet::TUNAI);
            }
        }

        // ---- Biaya operasional dan gaji (dibayar 3 hari lalu)
        $this->pada($this->hariIni->copy()->subDays(3)->setTime(10, 0));
        $this->biayaDanGaji($admin, $toko);

        // ---- Transfer dompet (setoran ke Super Admin)
        $this->pada($this->hariIni->copy()->subDays(4)->setTime(15, 0));
        $setoran = $transfer->buat($admin[2], $this->idDompet($toko[2], Dompet::TUNAI), $this->idDompetOwner(Dompet::TUNAI), 500_000, 'Setoran mingguan Cabang');
        $transfer->setujui($setoran->id_transfer, $owner);

        $this->pada($this->hariIni->copy()->subDays(2)->setTime(15, 0));
        $ditolak = $transfer->buat($admin[1], $this->idDompet($toko[1], Dompet::TUNAI), $this->idDompetOwner(Dompet::TUNAI), 300_000, 'Setoran (salah nominal)');
        $transfer->tolak($ditolak->id_transfer, $owner, 'Nominal tidak sesuai, ajukan ulang.');

        $this->pada($this->hariIni->copy()->setTime(9, 0));
        $transfer->buat($admin[1], $this->idDompet($toko[1], Dompet::TUNAI), $this->idDompetOwner(Dompet::TUNAI), 1_000_000, 'Setoran Pusat (menunggu persetujuan)');
        $transfer->buat($owner, $this->idDompetOwner(Dompet::TUNAI), $this->idDompet($toko[2], Dompet::NONTUNAI), 200_000, 'Tambahan saldo non-tunai Cabang');

        // ---- Mutasi stok
        $kecil = fn (int $n) => $produk->slice(0, $n)->map(fn ($p) => ['id_produk' => $p->id_produk, 'jumlah' => 3])->all();

        $this->pada($this->hariIni->copy()->subDays(5)->setTime(11, 0));
        $m1 = $mutasi->buat($admin[2], $toko[1]->id_toko, $toko[2]->id_toko, $kecil(3), 'Stok Cabang menipis');
        $mutasi->setujui($m1->id_mutasi, $owner);

        $this->pada($this->hariIni->copy()->subDays(3)->setTime(11, 0));
        $m2 = $mutasi->buat($admin[2], $toko[1]->id_toko, $toko[2]->id_toko, $kecil(2), 'Permintaan tambahan');
        $mutasi->tolak($m2->id_mutasi, $owner, 'Stok Pusat dipertahankan untuk promo.');

        $this->pada($this->hariIni->copy()->subDays(1)->setTime(11, 0));
        $mutasi->buat($owner, $toko[1]->id_toko, $toko[2]->id_toko, $kecil(2), 'Dikirim langsung oleh pemilik');

        $this->pada($this->hariIni->copy()->setTime(10, 0));
        $mutasi->buat($admin[2], $toko[1]->id_toko, $toko[2]->id_toko, $kecil(4), 'Menunggu persetujuan');

        Carbon::setTestNow();   // kembalikan jam normal

        $this->command?->info('Data contoh dibuat: ' . Produk::count() . ' produk, ' . Penjualan::count() . ' transaksi penjualan.');
    }

    // ------------------------------------------------------------------ data master

    private function dataMaster($toko): void
    {
        $kategori = collect(['Makanan', 'Minuman', 'Kebutuhan Rumah', 'Perawatan Diri'])
            ->mapWithKeys(fn ($n) => [$n => Kategori::create(['nama_kategori' => $n])->id_kategori]);

        foreach ([
            ['PT Sumber Pangan', 'Jl. Sudirman No. 10, Pekanbaru', '0761111111'],
            ['CV Minuman Segar', 'Jl. Riau No. 22, Pekanbaru', '0761222222'],
            ['UD Rumah Tangga Jaya', 'Jl. Soekarno-Hatta No. 5, Pekanbaru', '0761333333'],
        ] as [$nama, $alamat, $telp]) {
            Supplier::create(['nama_supplier' => $nama, 'alamat' => $alamat, 'telepon' => $telp]);
        }

        // [kode, nama, kategori, harga_beli, harga_jual, satuan]
        foreach ([
            ['MKN-001', 'Mie Instan Goreng',      'Makanan',         2800,  3500,  'pcs'],
            ['MKN-002', 'Biskuit Kelapa 120 g',   'Makanan',         6500,  8500,  'pcs'],
            ['MKN-003', 'Beras Premium 5 kg',     'Makanan',         62000, 76000, 'sak'],
            ['MKN-004', 'Minyak Goreng 1 L',      'Makanan',         15500, 19500, 'btl'],
            ['MNM-001', 'Air Mineral 600 ml',     'Minuman',         2000,  3000,  'btl'],
            ['MNM-002', 'Teh Botol 350 ml',       'Minuman',         3500,  5000,  'btl'],
            ['MNM-003', 'Kopi Sachet',            'Minuman',         1200,  2000,  'sch'],
            ['MNM-004', 'Susu UHT 250 ml',        'Minuman',         5500,  7500,  'ktk'],
            ['RMH-001', 'Sabun Cuci Piring 400 ml', 'Kebutuhan Rumah', 8000, 11000, 'btl'],
            ['RMH-002', 'Deterjen Bubuk 800 g',   'Kebutuhan Rumah', 14000, 18500, 'pak'],
            ['PRW-001', 'Sabun Mandi Batang',     'Perawatan Diri',  3000,  4500,  'pcs'],
            ['PRW-002', 'Pasta Gigi 120 g',       'Perawatan Diri',  9000,  12500, 'pcs'],
        ] as [$kode, $nama, $kat, $beli, $jual, $satuan]) {
            Produk::create([
                'kode_produk' => $kode, 'nama_produk' => $nama, 'id_kategori' => $kategori[$kat],
                'harga_beli' => $beli, 'harga_jual' => $jual, 'satuan' => $satuan, 'status' => 'aktif',
            ]);
        }
    }

    private function pegawai($toko): void
    {
        foreach ([
            [1, 'Siti Rahma',  'Kasir',          900_000],
            [1, 'Budi Santoso', 'Penjaga Gudang', 800_000],
            [2, 'Dewi Lestari', 'Kasir',          850_000],
            [2, 'Andi Pratama', 'Penjaga Toko',   750_000],
        ] as $i => [$idToko, $nama, $jabatan, $gaji]) {
            Pegawai::create([
                'id_toko' => $toko[$idToko]->id_toko, 'nama' => $nama, 'jabatan' => $jabatan,
                'no_hp' => '08123450' . str_pad($i + 1, 3, '0', STR_PAD_LEFT), 'gaji_pokok' => $gaji, 'status' => 'aktif',
            ]);
        }
    }

    /** Stok minimum: beberapa produk dibuat tinggi supaya ada yang tampil di daftar "stok menipis". */
    private function stokMinimum(): void
    {
        foreach (StokToko::all() as $s) {
            $s->update(['stok_minimum' => in_array($s->id_produk % 4, [0, 1], true) ? 15 : 5]);
        }
    }

    // ------------------------------------------------------------------ transaksi

    private function pada(Carbon $waktu): void
    {
        Carbon::setTestNow($waktu);
    }

    private function pembelian(User $admin, Toko $toko, Supplier $supplier, $produk, int $banyak, string $metode): void
    {
        $urut    = $this->pembelianKe[$toko->id_toko] = ($this->pembelianKe[$toko->id_toko] ?? 0) + 1;
        $idDompet = $this->idDompet($toko, $metode);

        DB::transaction(function () use ($admin, $toko, $supplier, $produk, $banyak, $idDompet, $urut) {
            $baris = $produk->map(fn ($p) => ['p' => $p, 'jumlah' => $banyak]);
            $total = round($baris->sum(fn ($b) => $b['jumlah'] * $b['p']->harga_beli), 2);

            $pembelian = Pembelian::create([
                'no_faktur' => sprintf('FK-%s-%03d', $toko->kode_toko, $urut), 'tanggal' => now()->toDateString(),
                'id_toko' => $toko->id_toko, 'id_supplier' => $supplier->id_supplier,
                'id_user' => $admin->id_user, 'id_dompet' => $idDompet, 'total' => $total,
            ]);

            foreach ($baris as $b) {
                DetailPembelian::create([
                    'id_pembelian' => $pembelian->id_pembelian, 'id_produk' => $b['p']->id_produk,
                    'harga_beli' => $b['p']->harga_beli, 'jumlah' => $b['jumlah'],
                    'subtotal' => $b['jumlah'] * $b['p']->harga_beli,
                ]);
                $this->stok->tambah($toko->id_toko, $b['p']->id_produk, $b['jumlah'], 'pembelian', $pembelian->id_pembelian, $admin->id_user);
            }

            $this->dompet->kurangi($idDompet, $total, 'pembelian', $pembelian->id_pembelian, $admin->id_user, "Pembelian {$pembelian->no_faktur}");
        });
    }

    private function penjualan(User $kasir, Toko $toko, $produk): void
    {
        $pilihan = $produk->shuffle()->take(mt_rand(1, 4));
        $items   = [];
        foreach ($pilihan as $p) {
            $ada = (int) StokToko::where('id_toko', $toko->id_toko)->where('id_produk', $p->id_produk)->value('stok');
            $jml = min(mt_rand(1, 6), $ada);
            if ($jml > 0) {
                $items[] = ['p' => $p, 'jumlah' => $jml];
            }
        }
        if (! $items) {
            return;
        }

        $kotor  = collect($items)->sum(fn ($it) => $it['p']->harga_jual * $it['jumlah']);
        $diskon = (mt_rand(1, 6) === 1) ? floor($kotor * 0.05 / 500) * 500 : 0;   // sekitar 1 dari 6 transaksi diskon 5%
        $total  = $kotor - $diskon;
        $metode = (mt_rand(1, 10) <= 4) ? Dompet::NONTUNAI : Dompet::TUNAI;
        $bayar  = $metode === Dompet::NONTUNAI ? $total : ceil($total / 5000) * 5000;

        DB::transaction(function () use ($kasir, $toko, $items, $total, $diskon, $bayar, $metode) {
            $sekarang = now();
            $urut = Penjualan::where('id_toko', $toko->id_toko)->whereDate('tanggal', $sekarang->toDateString())->count() + 1;

            $penjualan = Penjualan::create([
                'no_transaksi' => sprintf('TRX-%s-%s-%03d', $toko->kode_toko, $sekarang->format('Ymd'), $urut),
                'tanggal' => $sekarang, 'id_toko' => $toko->id_toko, 'id_user' => $kasir->id_user,
                'total' => $total, 'diskon' => $diskon, 'bayar' => $bayar,
                'kembalian' => round($bayar - $total, 2), 'metode_bayar' => $metode,
            ]);

            foreach ($items as $it) {
                DetailPenjualan::create([
                    'id_penjualan' => $penjualan->id_penjualan, 'id_produk' => $it['p']->id_produk,
                    'harga_beli' => $it['p']->harga_beli, 'harga_jual' => $it['p']->harga_jual,
                    'jumlah' => $it['jumlah'], 'subtotal' => round($it['p']->harga_jual * $it['jumlah'], 2),
                ]);
                $this->stok->kurangi($toko->id_toko, $it['p']->id_produk, $it['jumlah'], 'penjualan', $penjualan->id_penjualan, $kasir->id_user);
            }

            $this->dompet->tambah($this->idDompet($toko, $metode), $total, 'penjualan', $penjualan->id_penjualan, $kasir->id_user);
        });
    }

    private function biayaDanGaji(array $admin, array $toko): void
    {
        $kat   = KategoriBiaya::pluck('id_kategori_biaya', 'nama_kategori_biaya');
        $bulan = now()->month;
        $tahun = now()->year;

        // [toko, kategori, jumlah, keterangan]
        foreach ([
            [1, 'Listrik', 450_000, 'Tagihan PLN'],
            [1, 'Air', 150_000, 'Tagihan PDAM'],
            [1, KategoriBiaya::SEWA, 1_000_000, 'Sewa ruko bulanan'],
            [2, 'Listrik', 300_000, 'Tagihan PLN'],
            [2, 'Air', 100_000, 'Tagihan PDAM'],
        ] as [$idToko, $nama, $jumlah, $ket]) {
            DB::transaction(function () use ($admin, $toko, $kat, $idToko, $nama, $jumlah, $ket, $bulan, $tahun) {
                $biaya = BiayaOperasional::create([
                    'id_toko' => $toko[$idToko]->id_toko, 'id_kategori_biaya' => $kat[$nama],
                    'periode_bulan' => $bulan, 'periode_tahun' => $tahun, 'jumlah' => $jumlah,
                    'tanggal_bayar' => now()->toDateString(),
                    'tanggal_mulai' => $nama === KategoriBiaya::SEWA ? now()->startOfMonth()->toDateString() : null,
                    'tanggal_selesai' => $nama === KategoriBiaya::SEWA ? now()->endOfMonth()->toDateString() : null,
                    'keterangan' => $ket, 'id_user' => $admin[$idToko]->id_user,
                    'id_dompet' => $this->idDompet($toko[$idToko], Dompet::TUNAI),
                ]);
                $this->dompet->kurangi($biaya->id_dompet, $jumlah, 'biaya', $biaya->id_biaya, $admin[$idToko]->id_user,
                    "{$nama} " . BiayaOperasional::BULAN[$bulan] . " {$tahun}");
            });
        }

        $bonus = [0, 100_000];
        foreach (Pegawai::with('toko')->get() as $i => $pg) {
            $idToko = (int) $pg->id_toko === (int) $toko[1]->id_toko ? 1 : 2;
            $bns    = $bonus[$i % 2];
            $total  = $pg->gaji_pokok + 50_000 + $bns - 20_000;   // tunjangan 50rb, potongan 20rb

            DB::transaction(function () use ($admin, $toko, $pg, $idToko, $bns, $total, $bulan, $tahun) {
                $gaji = Penggajian::create([
                    'id_pegawai' => $pg->id_pegawai, 'id_toko' => $pg->id_toko,
                    'periode_bulan' => $bulan, 'periode_tahun' => $tahun,
                    'gaji_pokok' => $pg->gaji_pokok, 'tunjangan' => 50_000, 'bonus' => $bns, 'potongan' => 20_000,
                    'total_gaji' => $total, 'tanggal_bayar' => now()->toDateString(),
                    'id_user' => $admin[$idToko]->id_user, 'id_dompet' => $this->idDompet($toko[$idToko], Dompet::TUNAI),
                ]);
                $this->dompet->kurangi($gaji->id_dompet, $total, 'gaji', $gaji->id_gaji, $admin[$idToko]->id_user,
                    "Gaji {$pg->nama} " . BiayaOperasional::BULAN[$bulan] . " {$tahun}");
            });
        }
    }

    // ------------------------------------------------------------------ bantu

    private function idDompet(Toko $toko, string $jenis): int
    {
        return $this->dompet->dompetToko($toko->id_toko, $jenis)->id_dompet;
    }

    private function idDompetOwner(string $jenis): int
    {
        return $this->dompet->dompetSuperadmin($jenis)->id_dompet;
    }
}
