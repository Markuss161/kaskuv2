<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Toko;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TokoController extends Controller
{
    public function index(Request $request)
    {
        $toko = Toko::withCount('users')
            ->when($request->q, fn ($q, $cari) => $q->where(function ($w) use ($cari) {
                $w->where('nama_toko', 'like', "%{$cari}%")
                  ->orWhere('kode_toko', 'like', "%{$cari}%");
            }))
            ->orderBy('kode_toko')
            ->paginate(15)
            ->withQueryString();

        return view('toko.index', compact('toko'));
    }

    public function create()
    {
        return view('toko.form', ['toko' => new Toko(['status' => 'aktif'])]);
    }

    public function store(Request $request)
    {
        Toko::create($this->validasi($request) + ['status' => 'aktif']);

        return redirect()->route('toko.index')->with('sukses', 'Toko ditambahkan.');
    }

    public function edit(Toko $toko)
    {
        return view('toko.form', compact('toko'));
    }

    public function update(Request $request, Toko $toko)
    {
        $toko->update($this->validasi($request, $toko));

        return redirect()->route('toko.index')->with('sukses', 'Toko diperbarui.');
    }

    // Toko tidak dihapus (banyak data terkait), hanya diaktifkan/dinonaktifkan.
    public function toggleStatus(Toko $toko)
    {
        $baru = $toko->status === 'aktif' ? 'nonaktif' : 'aktif';
        $toko->update(['status' => $baru]);

        $pesan = $baru === 'nonaktif'
            ? "Toko {$toko->nama_toko} dinonaktifkan. Admin dan kasirnya tidak bisa login."
            : "Toko {$toko->nama_toko} diaktifkan.";

        return back()->with('sukses', $pesan);
    }

    private function validasi(Request $request, ?Toko $toko = null): array
    {
        $request->merge(['kode_toko' => strtoupper(trim((string) $request->kode_toko))]);

        return $request->validate([
            'kode_toko' => ['required', 'string', 'max:10', 'alpha_dash',
                Rule::unique('toko', 'kode_toko')->ignore($toko?->id_toko, 'id_toko')],
            'nama_toko' => ['required', 'string', 'max:120',
                Rule::unique('toko', 'nama_toko')->ignore($toko?->id_toko, 'id_toko')],
            'alamat'    => ['nullable', 'string', 'max:255'],
            'telepon'   => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ], [
            'kode_toko.unique' => 'Kode toko sudah dipakai.',
            'nama_toko.unique' => 'Nama toko sudah dipakai.',
            'telepon.regex'    => 'Telepon hanya boleh berisi angka dan tanda + - ( ).',
        ]);
    }
}
