<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\StokToko;
use App\Models\Toko;
use App\Models\User;
use App\Models\Penjualan;
use App\Models\BiayaOperasional;
use App\Models\Dompet;
use App\Models\MutasiStok;
use App\Models\TransferDompet;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        // Super Admin boleh memfilter toko (kosong = semua); Admin/Kasir terkunci ke tokonya.
        $tokoId = $me->isSuperadmin() ? $request->query('toko') : $me->id_toko;

        $data = ['tokoId' => $tokoId, 'tokoList' => collect()];

        if ($me->isKasir()) {
            return view('dashboard', $data);   // kasir: tampilan terbatas
        }

        if ($me->isSuperadmin()) {
            $data['tokoList']    = Toko::orderBy('nama_toko')->get();
            $data['jumlahToko']  = Toko::where('status', 'aktif')->count();
            $data['jumlahAdmin'] = User::where('role', 'admin')->where('status', 'aktif')->count();
            $data['jumlahProduk'] = Produk::where('status', 'aktif')->count();
        }

        $menipis = StokToko::where('stok_minimum', '>', 0)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id));

        $data['jumlahMenipis'] = (clone $menipis)->count();
        $data['stokMenipis']   = (clone $menipis)->with(['produk', 'toko'])->orderBy('stok')->limit(10)->get();

        $hariIni = Penjualan::whereDate('tanggal', today())
            ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id));

        $data['penjualanHariIni'] = (clone $hariIni)->sum('total');
        $data['jumlahTransaksi']  = (clone $hariIni)->count();
        $data['biayaBulanIni'] = BiayaOperasional::where('periode_bulan', now()->month)
            ->where('periode_tahun', now()->year)
            ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id))
            ->sum('jumlah');

        // Grafik penjualan 7 hari terakhir (hari tanpa transaksi tetap tampil bernilai 0).
        $perHari = Penjualan::selectRaw('DATE(tanggal) as hari, SUM(total) as jumlah')
            ->whereDate('tanggal', '>=', today()->subDays(6))
            ->whereDate('tanggal', '<=', today())
            ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id))
            ->groupByRaw('DATE(tanggal)')
            ->pluck('jumlah', 'hari');

        $data['grafik'] = collect(range(6, 0))->map(function ($i) use ($perHari) {
            $tgl = today()->subDays($i);

            return ['label' => $tgl->format('d/m'), 'total' => (float) ($perHari[$tgl->toDateString()] ?? 0)];
        });

        // Saldo dompet: toko (semua toko bila Super Admin tidak memilih toko) dan dompet pribadi Super Admin.
        $saldo = fn ($q) => $q->selectRaw('jenis, SUM(saldo) as total')->groupBy('jenis')->pluck('total', 'jenis');
        $toko  = $saldo(Dompet::whereNotNull('id_toko')->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id)));
        $data['saldoTokoTunai']    = (float) ($toko[Dompet::TUNAI] ?? 0);
        $data['saldoTokoNontunai'] = (float) ($toko[Dompet::NONTUNAI] ?? 0);

        if ($me->isSuperadmin()) {
            $saya = $saldo(Dompet::whereNull('id_toko'));
            $data['saldoSayaTunai']    = (float) ($saya[Dompet::TUNAI] ?? 0);
            $data['saldoSayaNontunai'] = (float) ($saya[Dompet::NONTUNAI] ?? 0);
            $data['setoranMenunggu']   = TransferDompet::where('status', TransferDompet::MENUNGGU)->count();
            $data['mutasiMenunggu']    = MutasiStok::where('status', MutasiStok::MENUNGGU)->count();
        }

        return view('dashboard', $data);
    }
}
