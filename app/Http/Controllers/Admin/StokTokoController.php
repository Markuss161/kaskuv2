<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\StokToko;
use App\Models\Toko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokTokoController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        // Admin terkunci ke tokonya; Super Admin memilih satu toko atau semua (kosong).
        $tokoId = $me->isSuperadmin() ? ($request->query('toko') ?: null) : $me->id_toko;

        $semuaToko = Toko::orderBy('nama_toko')->get();
        $kolomToko = $tokoId ? $semuaToko->where('id_toko', (int) $tokoId) : $semuaToko;
        abort_if($tokoId && $kolomToko->isEmpty(), 404);

        $produk = Produk::with('kategori')
            ->where('status', 'aktif')
            ->when($request->q, fn ($q, $cari) => $q->where(function ($w) use ($cari) {
                $w->where('nama_produk', 'like', "%{$cari}%")
                  ->orWhere('kode_produk', 'like', "%{$cari}%");
            }))
            ->when($request->boolean('menipis'), fn ($q) => $q->whereIn('id_produk',
                StokToko::select('id_produk')
                    ->where('stok_minimum', '>', 0)
                    ->whereColumn('stok', '<=', 'stok_minimum')
                    ->when($tokoId, fn ($s, $id) => $s->where('id_toko', $id))
            ))
            ->orderBy('nama_produk')
            ->paginate(20)
            ->withQueryString();

        // $stok[id_produk][id_toko] => baris stok_toko
        $stok = StokToko::whereIn('id_produk', $produk->pluck('id_produk'))
            ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id))
            ->get()
            ->groupBy('id_produk')
            ->map(fn ($g) => $g->keyBy('id_toko'));

        return view('stok.index', compact('produk', 'stok', 'kolomToko', 'semuaToko', 'tokoId'));
    }

    public function updateMinimum(Request $request, Produk $produk)
    {
        $me     = $request->user();
        $idToko = $me->isSuperadmin() ? (int) $request->input('id_toko') : (int) $me->id_toko;

        abort_unless(Toko::whereKey($idToko)->exists(), 404);

        $data = $request->validate([
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.integer'  => 'Stok minimum harus berupa angka bulat.',
            'stok_minimum.min'      => 'Stok minimum tidak boleh negatif.',
        ]);

        DB::table('stok_toko')->insertOrIgnore([
            'id_toko' => $idToko, 'id_produk' => $produk->id_produk, 'stok' => 0, 'stok_minimum' => 0,
        ]);
        DB::table('stok_toko')
            ->where('id_toko', $idToko)->where('id_produk', $produk->id_produk)
            ->update(['stok_minimum' => $data['stok_minimum']]);

        return back()->with('sukses', "Stok minimum {$produk->nama_produk} diperbarui.");
    }
}
