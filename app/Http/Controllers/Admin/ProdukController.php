<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $produk = Produk::with('kategori')
            ->when($request->q, fn ($q, $cari) => $q->where(function ($w) use ($cari) {
                $w->where('nama_produk', 'like', "%{$cari}%")
                  ->orWhere('kode_produk', 'like', "%{$cari}%");
            }))
            ->when($request->kategori, fn ($q, $id) => $q->where('id_kategori', $id))
            ->orderBy('nama_produk')
            ->paginate(15)
            ->withQueryString();

        $kategori = Kategori::orderBy('nama_kategori')->get();

        return view('produk.index', compact('produk', 'kategori'));
    }

    public function create()
    {
        return view('produk.form', [
            'produk'   => new Produk(['status' => 'aktif']),
            'kategori' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Produk::create($this->validasi($request));

        return redirect()->route('produk.index')->with('sukses', 'Produk ditambahkan.');
    }

    public function edit(Produk $produk)
    {
        return view('produk.form', [
            'produk'   => $produk,
            'kategori' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, Produk $produk)
    {
        $produk->update($this->validasi($request, $produk));

        return redirect()->route('produk.index')->with('sukses', 'Produk diperbarui.');
    }

    public function toggleStatus(Produk $produk)
    {
        $produk->update([
            'status' => $produk->status === 'aktif' ? 'nonaktif' : 'aktif',
        ]);

        return back()->with('sukses', 'Status produk diubah.');
    }

    private function validasi(Request $request, ?Produk $produk = null): array
    {
        return $request->validate([
            'kode_produk' => ['required', 'string', 'max:30',
                Rule::unique('produk', 'kode_produk')->ignore($produk?->id_produk, 'id_produk')],
            'nama_produk' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'exists:kategori,id_kategori'],
            'harga_beli'  => ['required', 'numeric', 'min:0'],
            'harga_jual'  => ['required', 'numeric', 'min:0', 'gt:harga_beli'],
            'satuan'      => ['required', 'string', 'max:20'],
            'status'      => ['required', Rule::in(['aktif', 'nonaktif'])],
            ], [
            'harga_jual.gt' => 'Harga jual harus lebih besar dari harga beli.',
        ]);
    }
}
