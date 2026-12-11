<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    public function index()
    {
        $kategori = Kategori::withCount('produk')->orderBy('nama_kategori')->get();
        return view('kategori.index', compact('kategori'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:80', 'unique:kategori,nama_kategori'],
        ]);
        Kategori::create($data);

        return back()->with('sukses', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Kategori $kategori)
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:80',
                Rule::unique('kategori', 'nama_kategori')->ignore($kategori->id_kategori, 'id_kategori')],
        ]);
        $kategori->update($data);

        return back()->with('sukses', 'Kategori diperbarui.');
    }

    public function destroy(Kategori $kategori)
    {
        if ($kategori->produk()->exists()) {
            return back()->withErrors(['hapus' => 'Kategori masih dipakai produk, tidak bisa dihapus.']);
        }
        $kategori->delete();

        return back()->with('sukses', 'Kategori dihapus.');
    }
}
