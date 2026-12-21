<?php

namespace App\Services;

use App\Models\KategoriBiaya;
use App\Models\Toko;
use App\Models\TransaksiDompet;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Semua angka laporan dihitung di database (SUM/GROUP BY), bukan di PHP, dan hanya membaca data.
 *
 * Dasar perhitungan:
 *  - Penjualan : tanggal transaksi.
 *  - Pembelian : tanggal pembelian.
 *  - Biaya & gaji : TANGGAL BAYAR (bukan periode tagihan), supaya rentang tanggal bebas dan
 *    laba rugi sejalan dengan arus kas. Kolom periode tetap ditampilkan di laporan biaya.
 *  - Arus kas  : buku besar dompet (transaksi_dompet).
 *  Pembelian barang BUKAN biaya: modalnya baru masuk laba rugi lewat HPP saat barang terjual.
 *  Mutasi stok tidak muncul di laporan keuangan mana pun.
 */
class LaporanService
{
    /** Format rupiah untuk tampilan, mis. "Rp 1.250.000" atau "-Rp 281.000". */
    public static function rupiah(float|int|string|null $nilai): string
    {
        $n = round((float) $nilai, 2);

        return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    }

    // ------------------------------------------------------------ penjualan

    /** @param  int[]  $idToko */
    public function penjualan(array $idToko, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $dasar = fn () => DB::table('penjualan')
            ->whereIn('id_toko', $idToko)
            ->whereDate('tanggal', '>=', $dari->toDateString())
            ->whereDate('tanggal', '<=', $sampai->toDateString());

        $kolom = "COUNT(*) as jumlah, COALESCE(SUM(diskon),0) as diskon, COALESCE(SUM(total),0) as total,"
            . " COALESCE(SUM(CASE WHEN metode_bayar = 'tunai' THEN total ELSE 0 END),0) as tunai,"
            . " COALESCE(SUM(CASE WHEN metode_bayar = 'nontunai' THEN total ELSE 0 END),0) as nontunai";

        $ringkasan = $this->bulatkan((array) $dasar()->selectRaw($kolom)->first(), ['jumlah']);
        $ringkasan['kotor'] = round($ringkasan['total'] + $ringkasan['diskon'], 2);   // sebelum diskon

        $harian = $dasar()->selectRaw("DATE(tanggal) as hari, {$kolom}")
            ->groupBy(DB::raw('DATE(tanggal)'))->orderBy('hari')->get()
            ->map(fn ($r) => (object) $this->bulatkan((array) $r, ['jumlah']));

        $nama = Toko::whereIn('id_toko', $idToko)->pluck('nama_toko', 'id_toko');
        $perToko = $dasar()->selectRaw("id_toko, {$kolom}")->groupBy('id_toko')->get()
            ->map(function ($r) use ($nama) {
                $r = (object) $this->bulatkan((array) $r, ['jumlah', 'id_toko']);
                $r->nama_toko = $nama[$r->id_toko] ?? "Toko #{$r->id_toko}";

                return $r;
            })
            ->sortBy('nama_toko')->values();

        return compact('ringkasan', 'harian', 'perToko');
    }

    // ------------------------------------------------------------ pembelian

    /** @param  int[]  $idToko */
    public function pembelian(array $idToko, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $baris = DB::table('pembelian as p')
            ->join('toko as t', 't.id_toko', '=', 'p.id_toko')
            ->join('supplier as s', 's.id_supplier', '=', 'p.id_supplier')
            ->whereIn('p.id_toko', $idToko)
            ->whereDate('p.tanggal', '>=', $dari->toDateString())
            ->whereDate('p.tanggal', '<=', $sampai->toDateString())
            ->orderBy('p.tanggal')->orderBy('p.id_pembelian')
            ->get(['p.no_faktur', 'p.tanggal', 't.nama_toko', 's.nama_supplier', 'p.total']);

        $total = round((float) $baris->sum('total'), 2);

        return compact('baris', 'total');
    }

    // ---------------------------------------------------------------- biaya

    /** @param  int[]  $idToko */
    public function biaya(array $idToko, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $operasional = DB::table('biaya_operasional as b')
            ->join('kategori_biaya as k', 'k.id_kategori_biaya', '=', 'b.id_kategori_biaya')
            ->join('toko as t', 't.id_toko', '=', 'b.id_toko')
            ->whereIn('b.id_toko', $idToko)
            ->whereDate('b.tanggal_bayar', '>=', $dari->toDateString())
            ->whereDate('b.tanggal_bayar', '<=', $sampai->toDateString())
            ->orderBy('b.tanggal_bayar')->orderBy('b.id_biaya')
            ->get(['b.tanggal_bayar', 't.nama_toko', 'k.nama_kategori_biaya', 'b.periode_bulan',
                   'b.periode_tahun', 'b.jumlah', 'b.keterangan']);

        $gaji = DB::table('penggajian as g')
            ->join('pegawai as p', 'p.id_pegawai', '=', 'g.id_pegawai')
            ->join('toko as t', 't.id_toko', '=', 'g.id_toko')
            ->whereIn('g.id_toko', $idToko)
            ->whereDate('g.tanggal_bayar', '>=', $dari->toDateString())
            ->whereDate('g.tanggal_bayar', '<=', $sampai->toDateString())
            ->orderBy('g.tanggal_bayar')->orderBy('g.id_gaji')
            ->get(['g.tanggal_bayar', 't.nama_toko', 'p.nama', 'g.periode_bulan', 'g.periode_tahun', 'g.total_gaji']);

        // Ringkasan: setiap kategori selalu tampil (walau 0), lalu gaji.
        $perKategori = $operasional->groupBy('nama_kategori_biaya')->map(fn ($g) => round((float) $g->sum('jumlah'), 2));
        $ringkasan = [];
        foreach (KategoriBiaya::orderBy('id_kategori_biaya')->pluck('nama_kategori_biaya') as $nama) {
            $ringkasan[$nama] = (float) ($perKategori[$nama] ?? 0);
        }
        $ringkasan['Gaji pegawai'] = round((float) $gaji->sum('total_gaji'), 2);

        $total = round(array_sum($ringkasan), 2);

        return compact('operasional', 'gaji', 'ringkasan', 'total');
    }

    // ------------------------------------------------------------ laba rugi

    /**
     * Satu kolom per toko ditambah kolom total. Bentuk tiap kolom:
     * pendapatan, hpp, laba_kotor, biaya[kategori => nilai], gaji, total_biaya, laba_bersih.
     *
     * @param  int[]  $idToko
     * @return array{kolom: array<int, array{id:int,nama:string}>, data: array<int, array>, total: array, kategori: string[]}
     */
    public function labaRugi(array $idToko, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $tgl = fn ($q, string $kolom) => $q
            ->whereDate($kolom, '>=', $dari->toDateString())
            ->whereDate($kolom, '<=', $sampai->toDateString());

        $pendapatan = $tgl(DB::table('penjualan')->whereIn('id_toko', $idToko), 'tanggal')
            ->selectRaw('id_toko, SUM(total) as v')->groupBy('id_toko')->pluck('v', 'id_toko');

        // HPP memakai harga_beli yang disalin ke detail saat transaksi, jadi tidak ikut berubah
        // bila harga beli produk berubah kemudian.
        $hpp = $tgl(DB::table('detail_penjualan as d')
                ->join('penjualan as p', 'p.id_penjualan', '=', 'd.id_penjualan')
                ->whereIn('p.id_toko', $idToko), 'p.tanggal')
            ->selectRaw('p.id_toko as id_toko, SUM(d.harga_beli * d.jumlah) as v')
            ->groupBy('p.id_toko')->pluck('v', 'id_toko');

        $biaya = $tgl(DB::table('biaya_operasional as b')
                ->join('kategori_biaya as k', 'k.id_kategori_biaya', '=', 'b.id_kategori_biaya')
                ->whereIn('b.id_toko', $idToko), 'b.tanggal_bayar')
            ->selectRaw('b.id_toko as id_toko, k.nama_kategori_biaya as nama, SUM(b.jumlah) as v')
            ->groupBy('b.id_toko', 'k.nama_kategori_biaya')->get()
            ->groupBy('id_toko');

        $gaji = $tgl(DB::table('penggajian')->whereIn('id_toko', $idToko), 'tanggal_bayar')
            ->selectRaw('id_toko, SUM(total_gaji) as v')->groupBy('id_toko')->pluck('v', 'id_toko');

        $kategori = KategoriBiaya::orderBy('id_kategori_biaya')->pluck('nama_kategori_biaya')->all();
        $toko = Toko::whereIn('id_toko', $idToko)->orderBy('nama_toko')->get(['id_toko', 'nama_toko']);

        $kolom = [];
        $data  = [];
        foreach ($toko as $t) {
            $id = (int) $t->id_toko;

            $rincian = [];
            foreach ($kategori as $nama) {
                $rincian[$nama] = round((float) ($biaya->get($id)?->firstWhere('nama', $nama)->v ?? 0), 2);
            }

            $kolom[] = ['id' => $id, 'nama' => $t->nama_toko];
            $data[$id] = $this->hitungLabaRugi(
                round((float) ($pendapatan[$id] ?? 0), 2),
                round((float) ($hpp[$id] ?? 0), 2),
                $rincian,
                round((float) ($gaji[$id] ?? 0), 2),
            );
        }

        // Kolom total = penjumlahan seluruh toko.
        $rincianTotal = [];
        foreach ($kategori as $nama) {
            $rincianTotal[$nama] = round(array_sum(array_map(fn ($d) => $d['biaya'][$nama], $data)), 2);
        }
        $total = $this->hitungLabaRugi(
            round(array_sum(array_column($data, 'pendapatan')), 2),
            round(array_sum(array_column($data, 'hpp')), 2),
            $rincianTotal,
            round(array_sum(array_column($data, 'gaji')), 2),
        );

        return compact('kolom', 'data', 'total', 'kategori');
    }

    private function hitungLabaRugi(float $pendapatan, float $hpp, array $biaya, float $gaji): array
    {
        $totalBiaya = round(array_sum($biaya) + $gaji, 2);

        return [
            'pendapatan'  => $pendapatan,
            'hpp'         => $hpp,
            'laba_kotor'  => round($pendapatan - $hpp, 2),
            'biaya'       => $biaya,
            'gaji'        => $gaji,
            'total_biaya' => $totalBiaya,
            'laba_bersih' => round($pendapatan - $hpp - $totalBiaya, 2),
        ];
    }

    // ------------------------------------------------------------- arus kas

    /**
     * Arus kas dari buku besar dompet. Saldo awal = jumlah seluruh mutasi SEBELUM tanggal mulai
     * (setiap perubahan saldo tercatat, dan saldo dompet selalu mulai dari 0).
     * Uang masuk/keluar dipisah dari tanda jumlah (positif = masuk, negatif = keluar).
     *
     * @param  Collection<int, \App\Models\Dompet>  $dompet
     */
    public function arusKas(Collection $dompet, CarbonInterface $dari, CarbonInterface $sampai): array
    {
        $ids   = $dompet->pluck('id_dompet')->all();
        $mulai = $dari->copy()->startOfDay()->toDateTimeString();
        $akhir = $sampai->copy()->endOfDay()->toDateTimeString();

        $awal = DB::table('transaksi_dompet')
            ->whereIn('id_dompet', $ids)->where('tanggal', '<', $mulai)
            ->selectRaw('id_dompet, SUM(jumlah) as v')->groupBy('id_dompet')->pluck('v', 'id_dompet');

        $mutasi = DB::table('transaksi_dompet')
            ->whereIn('id_dompet', $ids)->where('tanggal', '>=', $mulai)->where('tanggal', '<=', $akhir)
            ->selectRaw('id_dompet, jenis_transaksi,'
                . ' SUM(CASE WHEN jumlah > 0 THEN jumlah ELSE 0 END) as masuk,'
                . ' SUM(CASE WHEN jumlah < 0 THEN -jumlah ELSE 0 END) as keluar')
            ->groupBy('id_dompet', 'jenis_transaksi')->get();

        $perDompet = [];
        foreach ($dompet->sortBy(fn ($d) => $d->nama) as $d) {
            $m      = $mutasi->where('id_dompet', $d->id_dompet);
            $masuk  = round((float) $m->sum('masuk'), 2);
            $keluar = round((float) $m->sum('keluar'), 2);
            $saldoAwal = round((float) ($awal[$d->id_dompet] ?? 0), 2);

            $perDompet[] = [
                'nama'   => $d->nama,
                'awal'   => $saldoAwal,
                'masuk'  => $masuk,
                'keluar' => $keluar,
                'akhir'  => round($saldoAwal + $masuk - $keluar, 2),
            ];
        }

        // Rincian per jenis transaksi untuk seluruh dompet yang dipilih.
        $rincian = fn (string $arah) => collect(TransaksiDompet::LABEL)
            ->map(fn ($label, $jenis) => round((float) $mutasi->where('jenis_transaksi', $jenis)->sum($arah), 2))
            ->filter(fn ($v) => $v > 0)
            ->mapWithKeys(fn ($v, $jenis) => [TransaksiDompet::LABEL[$jenis] => $v])
            ->all();

        $total = [
            'awal'   => round(array_sum(array_column($perDompet, 'awal')), 2),
            'masuk'  => round(array_sum(array_column($perDompet, 'masuk')), 2),
            'keluar' => round(array_sum(array_column($perDompet, 'keluar')), 2),
            'akhir'  => round(array_sum(array_column($perDompet, 'akhir')), 2),
        ];

        return [
            'dompet' => $perDompet,
            'total'  => $total,
            'masuk'  => $rincian('masuk'),
            'keluar' => $rincian('keluar'),
        ];
    }

    // ------------------------------------------------------------- internal

    /** Ubah kolom angka hasil query (string/float tergantung driver) menjadi float; kolom bilangan bulat jadi int. */
    private function bulatkan(array $baris, array $bulat = []): array
    {
        foreach ($baris as $k => $v) {
            if ($k === 'hari' || $k === 'nama_toko') {
                continue;
            }
            $baris[$k] = in_array($k, $bulat, true) ? (int) $v : round((float) $v, 2);
        }

        return $baris;
    }
}
