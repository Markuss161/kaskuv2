<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPembelian;
use App\Services\StokService;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\Toko;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PembelianController extends Controller
{
        public function index(Request $request)
    {
        $pembelian = Pembelian::with(['supplier', 'user'])
            ->where('id_toko', $request->user()->id_toko)          // <- scope toko
            ->when($request->dari, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_pembelian')
            ->paginate(15)
            ->withQueryString();

        return view('pembelian.index', compact('pembelian'));
    }
        public function create(Request $request)
    {
        return view('pembelian.create', [
            'supplier' => Supplier::orderBy('nama_supplier')->get(),
            'produk'   => Produk::where('status', 'aktif')->orderBy('nama_produk')->get(),
        ]);
    }

    public function store(Request $request, StokService $stok)
{
    $request->merge(['id_toko' => $request->user()->id_toko]);

    $data = $request->validate([
        // ... sama persis seperti sebelumnya (rules + pesan)
    ]);

    $userId = $request->user()->id_user;
    $produkRugi = [];

    $pembelian = DB::transaction(function () use ($data, $userId, $stok, &$produkRugi) {
        $total = collect($data['items'])
            ->sum(fn ($it) => $it['jumlah'] * $it['harga_beli']);

        $pembelian = Pembelian::create([
            'no_faktur'   => $data['no_faktur'],
            'tanggal'     => $data['tanggal'],
            'id_toko'     => $data['id_toko'],
            'id_supplier' => $data['id_supplier'],
            'id_user'     => $userId,
            'total'       => $total,
        ]);

        foreach ($data['items'] as $it) {
            DetailPembelian::create([
                'id_pembelian' => $pembelian->id_pembelian,
                'id_produk'    => $it['id_produk'],
                'harga_beli'   => $it['harga_beli'],
                'jumlah'       => $it['jumlah'],
                'subtotal'     => $it['jumlah'] * $it['harga_beli'],
            ]);

            // Tambah stok + catat riwayat lewat StokService.
            $stok->tambah($data['id_toko'], $it['id_produk'], $it['jumlah'],
                'pembelian', $pembelian->id_pembelian, $userId);

            // Harga beli terakhir.
            $produk = Produk::find($it['id_produk']);
            $produk->update(['harga_beli' => $it['harga_beli']]);
            if ($produk->harga_jual <= $produk->harga_beli) {
                $produkRugi[] = $produk->nama_produk;
            }
        }

        return $pembelian;
    });

    $redirect = redirect()->route('pembelian.show', $pembelian)
        ->with('sukses', 'Pembelian dicatat dan stok bertambah.');

    if ($produkRugi) {
        $redirect->with('peringatan',
            'Harga jual belum di atas harga beli baru untuk: ' . implode(', ', $produkRugi) . '.');
    }

    return $redirect;
}

    public function show(Request $request, Pembelian $pembelian)
{
    abort_if($pembelian->id_toko !== $request->user()->id_toko, 403);
        $pembelian->load(['toko', 'supplier', 'user', 'detail.produk']);

        return view('pembelian.show', compact('pembelian'));
    }
}
