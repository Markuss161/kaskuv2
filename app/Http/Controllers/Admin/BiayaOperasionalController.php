<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SaldoTidakCukupException;
use App\Http\Controllers\Controller;
use App\Models\BiayaOperasional;
use App\Models\Dompet;
use App\Models\KategoriBiaya;
use App\Services\DompetService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $idToko = (int) $request->user()->id_toko;
        Dompet::buatUntukToko($idToko);       // jaga-jaga untuk toko lama

        $query = BiayaOperasional::with(['kategori', 'user', 'dompet'])
            ->where('id_toko', $idToko)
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
            'dompet'   => Dompet::milikToko($idToko)->orderBy('jenis')->get(),
            'baru'     => new BiayaOperasional([
                'periode_bulan' => now()->month,
                'periode_tahun' => now()->year,
                'tanggal_bayar' => now(),
            ]),
        ]);
    }

    public function store(Request $request, DompetService $dompet)
    {
        $data = $this->validasi($request) + [
            'id_toko' => $request->user()->id_toko,     // selalu dari akun, bukan dari form
            'id_user' => $request->user()->id_user,
        ];

        $kategori = KategoriBiaya::find($data['id_kategori_biaya']);
        $label    = "{$kategori->nama_kategori_biaya} " . BiayaOperasional::BULAN[(int) $data['periode_bulan']] . " {$data['periode_tahun']}";

        try {
            // Biaya tersimpan dan saldo dompet berkurang dalam satu transaksi: salah satu gagal, keduanya batal.
            DB::transaction(function () use ($data, $dompet, $label) {
                $biaya = BiayaOperasional::create($data);

                $dompet->kurangi($data['id_dompet'], $data['jumlah'], 'biaya', $biaya->id_biaya,
                    $data['id_user'], $label);
            });
        } catch (SaldoTidakCukupException $e) {
            return back()->withInput()->withErrors(['id_dompet' => $e->getMessage()]);
        } catch (QueryException $e) {
            // Pengaman bila dua permintaan bersamaan lolos validasi (unique index database).
            if ($e->getCode() === '23000') {
                return back()->withInput()->withErrors([
                    'periode_bulan' => 'Biaya jenis ini untuk bulan dan tahun tersebut sudah tercatat.',
                ]);
            }
            throw $e;
        }

        return redirect()->route('biaya.index')->with('sukses', 'Biaya operasional dicatat dan saldo dompet berkurang.');
    }

    public function edit(Request $request, BiayaOperasional $biaya)
    {
        $this->pastikanAkses($request, $biaya);

        return view('biaya.edit', ['biaya' => $biaya->load(['kategori', 'dompet'])]);
    }

    /**
     * Hanya kolom yang tidak menyangkut uang yang boleh diubah (keterangan, tanggal bayar).
     * Nominal/jenis/periode/dompet yang salah: hapus lalu catat ulang.
     */
    public function update(Request $request, BiayaOperasional $biaya)
    {
        $this->pastikanAkses($request, $biaya);

        $biaya->update($request->validate([
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'keterangan'    => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_bayar.before_or_equal' => 'Tanggal bayar tidak boleh melebihi hari ini.',
        ]));

        return redirect()->route('biaya.index')->with('sukses', 'Biaya operasional diperbarui.');
    }

    public function destroy(Request $request, BiayaOperasional $biaya, DompetService $dompet)
    {
        $this->pastikanAkses($request, $biaya);

        // Hapus + kembalikan saldo (entri pembatalan) dalam satu transaksi.
        $dikembalikan = DB::transaction(function () use ($biaya, $dompet, $request) {
            $pembatalan = $dompet->batalkan('biaya', $biaya->id_biaya, $request->user()->id_user);
            $biaya->delete();

            return $pembatalan !== null;
        });

        return redirect()->route('biaya.index')->with('sukses', $dikembalikan
            ? 'Biaya operasional dihapus dan saldo dompet dikembalikan.'
            : 'Biaya operasional dihapus.');
    }

    // ---------------------------------------------------------------- internal

    private function pastikanAkses(Request $request, BiayaOperasional $biaya): void
    {
        abort_unless((int) $biaya->id_toko === (int) $request->user()->id_toko, 403);
    }

    private function validasi(Request $request): array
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
                        ->where('periode_tahun', $request->periode_tahun))],
            'periode_tahun'     => ['required', 'integer', 'between:2000,2100'],
            'jumlah'            => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'id_dompet'         => ['required', Rule::exists('dompet', 'id_dompet')->where('id_toko', $idToko)],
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
            'id_dompet.required'              => 'Pilih dompet sumber pembayaran.',
            'id_dompet.exists'                => 'Dompet tidak valid untuk toko Anda.',
            'tanggal_bayar.before_or_equal'   => 'Tanggal bayar tidak boleh melebihi hari ini.',
            'tanggal_mulai.required'          => 'Tanggal mulai sewa wajib diisi.',
            'tanggal_selesai.required'        => 'Tanggal berakhir sewa wajib diisi.',
            'tanggal_selesai.after_or_equal'  => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        // Jenis selain sewa: kolom tanggal sewa dikosongkan.
        return $data + ['tanggal_mulai' => null, 'tanggal_selesai' => null];
    }
}
