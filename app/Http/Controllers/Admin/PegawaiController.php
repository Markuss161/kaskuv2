<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'q'      => ['nullable', 'string', 'max:100'],
        ]);

        $pegawai = Pegawai::withCount('penggajian')
            ->where('id_toko', $request->user()->id_toko)
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('nama', 'like', "%{$v}%")
                ->orWhere('jabatan', 'like', "%{$v}%")))
            ->orderBy('status')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('pegawai.index', compact('pegawai'));
    }

    public function create()
    {
        return view('pegawai.create', ['pegawai' => new Pegawai()]);
    }

    public function store(Request $request)
    {
        Pegawai::create($this->validasi($request) + [
            'id_toko' => $request->user()->id_toko,     // selalu dari akun, bukan dari form
            'status'  => 'aktif',
        ]);

        return redirect()->route('pegawai.index')->with('sukses', 'Pegawai ditambahkan.');
    }

    public function edit(Request $request, Pegawai $pegawai)
    {
        $this->pastikanAkses($request, $pegawai);

        return view('pegawai.edit', compact('pegawai'));
    }

    /** Mengubah gaji pokok tidak mengubah gaji yang sudah dibayar (nilainya disalin ke penggajian). */
    public function update(Request $request, Pegawai $pegawai)
    {
        $this->pastikanAkses($request, $pegawai);

        $pegawai->update($this->validasi($request));

        return redirect()->route('pegawai.index')->with('sukses', 'Data pegawai diperbarui.');
    }

    public function toggleStatus(Request $request, Pegawai $pegawai)
    {
        $this->pastikanAkses($request, $pegawai);

        $pegawai->update(['status' => $pegawai->aktif() ? 'nonaktif' : 'aktif']);

        return back()->with('sukses', "Pegawai {$pegawai->nama} sekarang {$pegawai->status}.");
    }

    /** Pegawai yang sudah pernah digaji tidak dihapus (riwayat gaji harus utuh), cukup dinonaktifkan. */
    public function destroy(Request $request, Pegawai $pegawai)
    {
        $this->pastikanAkses($request, $pegawai);

        if ($pegawai->penggajian()->exists()) {
            return back()->withErrors(['hapus' => "{$pegawai->nama} sudah memiliki riwayat gaji dan tidak dapat dihapus. Nonaktifkan saja."]);
        }

        $pegawai->delete();

        return redirect()->route('pegawai.index')->with('sukses', 'Pegawai dihapus.');
    }

    // ---------------------------------------------------------------- internal

    private function pastikanAkses(Request $request, Pegawai $pegawai): void
    {
        abort_unless((int) $pegawai->id_toko === (int) $request->user()->id_toko, 403);
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama'       => ['required', 'string', 'max:100'],
            'jabatan'    => ['nullable', 'string', 'max:50'],
            'no_hp'      => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'gaji_pokok' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
        ], [
            'nama.required'       => 'Nama pegawai wajib diisi.',
            'no_hp.regex'         => 'No. HP hanya boleh berisi angka, spasi, tanda + - ( ).',
            'gaji_pokok.required' => 'Gaji pokok wajib diisi.',
            'gaji_pokok.gt'       => 'Gaji pokok harus lebih dari 0.',
        ]);
    }
}
