<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $supplier = Supplier::when($request->q, fn ($q, $cari) =>
                $q->where('nama_supplier', 'like', "%{$cari}%"))
            ->orderBy('nama_supplier')
            ->paginate(15)
            ->withQueryString();

        return view('supplier.index', compact('supplier'));
    }

    public function create()
    {
        return view('supplier.form', ['supplier' => new Supplier()]);
    }

    public function store(Request $request)
    {
        Supplier::create($this->validasi($request));

        return redirect()->route('supplier.index')->with('sukses', 'Supplier ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        return view('supplier.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validasi($request));

        return redirect()->route('supplier.index')->with('sukses', 'Supplier diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        try {
            $supplier->delete();
        } catch (QueryException $e) {
            // 23000 = pelanggaran foreign key (supplier sudah dipakai di pembelian)
            if ($e->getCode() === '23000') {
                return back()->withErrors(['hapus' => 'Supplier sudah dipakai di data pembelian, tidak bisa dihapus.']);
            }
            throw $e;
        }

        return back()->with('sukses', 'Supplier dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_supplier' => ['required', 'string', 'max:120'],
            'alamat'        => ['nullable', 'string', 'max:255'],
            'telepon'       => ['nullable', 'string', 'max:20'],
        ]);
    }
}
