<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiayaOperasional;
use App\Models\KategoriBiaya;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BiayaOperasionalController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'jenis' => ['nullable', 'integer'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $query = BiayaOperasional::with(['kategori', 'user'])
            ->where('id_toko', $request->user()->id_toko)
            ->when($request->jenis, fn ($q, $v) => $q->where('id_kategori_biaya', $v))
            ->when($request->bulan, fn ($q, $v) => $q->where('periode_bulan', $v))
            ->when($request->tahun, fn ($q, $v) => $q->where('periode_tahun', $v));

        $total = (clone $query)->sum('jumlah');

        $biaya = $query->orderByDesc('periode_tahun')
            ->orderByDesc('periode_bulan')
            ->orderByDesc('id_biaya')
            ->paginate(15)
            ->withQueryString();

        return view('biaya.index', [
            'biaya'    => $biaya,
            'total'    => $total,
            'kategori' => KategoriBiaya::orderBy('id_kategori_biaya')->get(),
            'baru'     => new BiayaOperasional([
                'periode_bulan' => now()->month,
                'periode_tahun' => now()->year,
                'tanggal_bayar' => now(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request) + [
            'id_toko' => $request->user()->id_toko,     // selalu dari akun, bukan dari form
            'id_user' => $request->user()->id_user,
        ];

        try {
            BiayaOperasional::create($data);
        } catch (QueryException $e) {
            // Pengaman bila dua permintaan bersamaan lolos validasi (unique index database).
            if ($e->getCode() === '23000') {
                return back()->withInput()->withErrors([
                    'periode_bulan' => 'Biaya jenis ini untuk bulan dan tahun tersebut sudah tercatat.',
                ]);
            }
            throw $e;
        }

        return redirect()->route('biaya.index')->with('sukses', 'Biaya operasional dicatat.');
    }

    public function edit(Request $request, BiayaOperasional $biaya)
    {
        $this->pastikanAkses($request, $biaya);

        return view('biaya.edit', [
            'biaya'    => $biaya,
            'kategori' => KategoriBiaya::orderBy('id_kategori_biaya')->get(),
        ]);
    }

    public function update(Request $request, BiayaOperasional $biaya)
    {
        $this->pastikanAkses($request, $biaya);

        $biaya->update($this->validasi($request, $biaya));

        return redirect()->route('biaya.index')->with('sukses', 'Biaya operasional diperbarui.');
    }

    public function destroy(Request $request, BiayaOperasional $biaya)
    {
        $this->pastikanAkses($request, $biaya);

        $biaya->delete();

        return redirect()->route('biaya.index')->with('sukses', 'Biaya operasional dihapus.');
    }

    // ---------------------------------------------------------------- internal

    private function pastikanAkses(Request $request, BiayaOperasional $biaya): void
    {
        abort_unless((int) $biaya->id_toko === (int) $request->user()->id_toko, 403);
    }

    private function validasi(Request $request, ?BiayaOperasional $biaya = null): array
    {
        $idToko = $request->user()->id_toko;

        $sewa = KategoriBiaya::where('id_kategori_biaya', (int) $request->id_kategori_biaya)
            ->where('nama_kategori_biaya', KategoriBiaya::SEWA)
            ->exists();

        $aturan = [
            'id_kategori_biaya' => ['required', 'exists:kategori_biaya,id_kategori_biaya'],
            'periode_bulan'     => ['required', 'integer', 'between:1,12',
                Rule::unique('biaya_operasional', 'periode_bulan')
                    ->where(fn ($q) => $q->where('id_toko', $idToko)
                        ->where('id_kategori_biaya', $request->id_kategori_biaya)
                        ->where('periode_tahun', $request->periode_tahun))
                    ->ignore($biaya?->id_biaya, 'id_biaya')],
            'periode_tahun'     => ['required', 'integer', 'between:2000,2100'],
            'jumlah'            => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'tanggal_bayar'     => ['required', 'date', 'before_or_equal:today'],
            'keterangan'        => ['nullable', 'string', 'max:255'],
        ];

        if ($sewa) {
            $aturan['tanggal_mulai']   = ['required', 'date'];
            $aturan['tanggal_selesai'] = ['required', 'date', 'after_or_equal:tanggal_mulai'];
        }

        $data = $request->validate($aturan, [
            'id_kategori_biaya.required'      => 'Pilih jenis biaya.',
            'periode_bulan.unique'            => 'Biaya jenis ini untuk bulan dan tahun tersebut sudah tercatat.',
            'periode_bulan.between'           => 'Bulan harus antara 1 dan 12.',
            'jumlah.gt'                       => 'Nominal harus lebih dari 0.',
            'tanggal_bayar.before_or_equal'   => 'Tanggal bayar tidak boleh melebihi hari ini.',
            'tanggal_mulai.required'          => 'Tanggal mulai sewa wajib diisi.',
            'tanggal_selesai.required'        => 'Tanggal berakhir sewa wajib diisi.',
            'tanggal_selesai.after_or_equal'  => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        // Jenis selain sewa: kolom tanggal sewa dikosongkan.
        return $data + ['tanggal_mulai' => null, 'tanggal_selesai' => null];
    }
}
