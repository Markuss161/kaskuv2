<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Toko;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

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

        /**
     * Toko hanya boleh dihapus bila belum punya riwayat apa pun.
     * Akun, dompet kosong, dan baris stok kosong milik toko ikut terhapus.
     */
    public function destroy(Toko $toko)
    {
        try {
            $alasan = DB::transaction(function () use ($toko) {
                Toko::whereKey($toko->getKey())->lockForUpdate()->first();

                $riwayat = $this->riwayatToko($toko);
                if ($riwayat) {
                    return $riwayat;
                }

                $toko->stok()->delete();
                $toko->dompet()->delete();
                $toko->users()->delete();
                $toko->delete();

                return [];
            });
        } catch (QueryException $e) {
            // 23000 = pelanggaran foreign key (masih ada data lain yang merujuk)
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $alasan = ['data lain yang masih terhubung'];
        }

        if ($alasan) {
            return back()->withErrors(['hapus' => "Toko {$toko->nama_toko} tidak bisa dihapus karena sudah memiliki "
                . implode(', ', $alasan) . '. Nonaktifkan saja.']);
        }

        return redirect()->route('toko.index')->with('sukses', "Toko {$toko->nama_toko} dihapus.");
    }

    /** Daftar jenis data yang membuat toko tidak boleh dihapus. */
    private function riwayatToko(Toko $toko): array
    {
        $id = $toko->id_toko;
        $dompet = $toko->dompet()->pluck('id_dompet');

        $cek = [
            'penjualan'         => DB::table('penjualan')->where('id_toko', $id),
            'pembelian'         => DB::table('pembelian')->where('id_toko', $id),
            'biaya operasional' => DB::table('biaya_operasional')->where('id_toko', $id),
            'pegawai'           => DB::table('pegawai')->where('id_toko', $id),
            'penggajian'        => DB::table('penggajian')->where('id_toko', $id),
            'riwayat stok'      => DB::table('riwayat_stok')->where('id_toko', $id),
            'sisa stok'         => DB::table('stok_toko')->where('id_toko', $id)->where('stok', '!=', 0),
            'mutasi stok'       => DB::table('mutasi_stok')->where(fn ($q) => $q
                                        ->where('id_toko_asal', $id)->orWhere('id_toko_tujuan', $id)),
            'saldo dompet'      => DB::table('dompet')->where('id_toko', $id)->where('saldo', '!=', 0),
            'transaksi dompet'  => DB::table('transaksi_dompet')->whereIn('id_dompet', $dompet),
            'transfer dompet'   => DB::table('transfer_dompet')->where(fn ($q) => $q
                                        ->whereIn('id_dompet_asal', $dompet)->orWhereIn('id_dompet_tujuan', $dompet)),
        ];

        return array_keys(array_filter($cek, fn ($query) => $query->exists()));
    }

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
