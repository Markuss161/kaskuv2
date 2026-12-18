<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\StokToko;
use App\Models\Toko;
use App\Models\User;
use App\Models\Penjualan;
use App\Models\BiayaOperasional;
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

        // TODO setelah modul penjualan jadi: penjualan hari ini, jumlah transaksi,
        $hariIni = Penjualan::whereDate('tanggal', today())
        ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id));

        $data['penjualanHariIni'] = (clone $hariIni)->sum('total');
        $data['jumlahTransaksi']  = (clone $hariIni)->count();
        $data['biayaBulanIni'] = BiayaOperasional::where('periode_bulan', now()->month)
            ->where('periode_tahun', now()->year)
            ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id))
            ->sum('jumlah');
        // biaya bulan ini, grafik 7 hari, dan permintaan mutasi menunggu.

        return view('dashboard', $data);
    }
}
