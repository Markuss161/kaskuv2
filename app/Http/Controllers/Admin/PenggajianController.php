<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SaldoTidakCukupException;
use App\Http\Controllers\Controller;
use App\Models\BiayaOperasional;
use App\Models\Dompet;
use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Services\DompetService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenggajianController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'bulan'   => ['nullable', 'integer', 'between:1,12'],
            'tahun'   => ['nullable', 'integer', 'between:2000,2100'],
            'pegawai' => ['nullable', 'integer'],
        ]);

        $idToko = (int) $request->user()->id_toko;
        Dompet::buatUntukToko($idToko);       // jaga-jaga untuk toko lama

        $query = Penggajian::with(['pegawai', 'dompet', 'user'])
            ->where('id_toko', $idToko)
            ->when($request->bulan, fn ($q, $v) => $q->where('periode_bulan', $v))
            ->when($request->tahun, fn ($q, $v) => $q->where('periode_tahun', $v))
            ->when($request->pegawai, fn ($q, $v) => $q->where('id_pegawai', $v));

        $total = (clone $query)->sum('total_gaji');

        $gaji = $query->orderByDesc('periode_tahun')
            ->orderByDesc('periode_bulan')
            ->orderByDesc('id_gaji')
            ->paginate(15)
            ->withQueryString();

        return view('gaji.index', [
            'gaji'         => $gaji,
            'total'        => $total,
            'pegawaiAktif' => Pegawai::where('id_toko', $idToko)->aktif()->orderBy('nama')->get(),
            'semuaPegawai' => Pegawai::where('id_toko', $idToko)->orderBy('nama')->get(),
            'dompet'       => Dompet::milikToko($idToko)->orderBy('jenis')->get(),
        ]);
    }

    public function store(Request $request, DompetService $dompet)
    {
        $idToko = (int) $request->user()->id_toko;

        $data = $request->validate([
            'periode_bulan' => ['required', 'integer', 'between:1,12'],
            'periode_tahun' => ['required', 'integer', 'between:2000,2100'],
            'id_pegawai'    => ['required',
                // Pegawai harus milik toko ini dan aktif.
                Rule::exists('pegawai', 'id_pegawai')->where('id_toko', $idToko)->where('status', 'aktif'),
                // Satu pegawai hanya digaji sekali per periode.
                Rule::unique('penggajian', 'id_pegawai')->where(fn ($q) => $q
                    ->where('periode_bulan', $request->periode_bulan)
                    ->where('periode_tahun', $request->periode_tahun))],
            'tunjangan'     => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'bonus'         => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'potongan'      => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'id_dompet'     => ['required', Rule::exists('dompet', 'id_dompet')->where('id_toko', $idToko)],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'id_pegawai.required'           => 'Pilih pegawai.',
            'id_pegawai.exists'             => 'Pegawai tidak ditemukan atau tidak aktif.',
            'id_pegawai.unique'             => 'Pegawai ini sudah digaji untuk periode tersebut.',
            'id_dompet.required'            => 'Pilih dompet sumber pembayaran.',
            'id_dompet.exists'              => 'Dompet tidak valid untuk toko Anda.',
            'tanggal_bayar.before_or_equal' => 'Tanggal bayar tidak boleh melebihi hari ini.',
        ]);

        // Gaji pokok diambil dari data pegawai (bukan dari form) dan total dihitung ulang di server.
        $pegawai   = Pegawai::findOrFail($data['id_pegawai']);
        $pokok     = $this->sen($pegawai->gaji_pokok);
        $tunjangan = $this->sen($data['tunjangan'] ?? 0);
        $bonus     = $this->sen($data['bonus'] ?? 0);
        $potongan  = $this->sen($data['potongan'] ?? 0);
        $total     = $pokok + $tunjangan + $bonus - $potongan;

        if ($total <= 0) {
            throw ValidationException::withMessages([
                'potongan' => 'Potongan tidak boleh sama dengan atau melebihi gaji pokok + tunjangan + bonus.',
            ]);
        }

        $userId = $request->user()->id_user;
        $label  = "Gaji {$pegawai->nama} " . BiayaOperasional::BULAN[(int) $data['periode_bulan']] . " {$data['periode_tahun']}";

        try {
            // Gaji tersimpan dan saldo dompet berkurang dalam satu transaksi: salah satu gagal, keduanya batal.
            $penggajian = DB::transaction(function () use ($data, $pegawai, $idToko, $userId, $pokok, $tunjangan, $bonus, $potongan, $total, $dompet, $label) {
                $gaji = Penggajian::create([
                    'id_pegawai'    => $pegawai->id_pegawai,
                    'id_toko'       => $idToko,
                    'periode_bulan' => $data['periode_bulan'],
                    'periode_tahun' => $data['periode_tahun'],
                    'gaji_pokok'    => $this->rupiah($pokok),
                    'tunjangan'     => $this->rupiah($tunjangan),
                    'bonus'         => $this->rupiah($bonus),
                    'potongan'      => $this->rupiah($potongan),
                    'total_gaji'    => $this->rupiah($total),
                    'tanggal_bayar' => $data['tanggal_bayar'],
                    'id_user'       => $userId,
                    'id_dompet'     => $data['id_dompet'],
                ]);

                $dompet->kurangi($data['id_dompet'], $this->rupiah($total), 'gaji', $gaji->id_gaji, $userId, $label);

                return $gaji;
            });
        } catch (SaldoTidakCukupException $e) {
            return back()->withInput()->withErrors(['id_dompet' => $e->getMessage()]);
        } catch (QueryException $e) {
            // Pengaman bila dua permintaan bersamaan lolos validasi (unique index database).
            if ($e->getCode() === '23000') {
                return back()->withInput()->withErrors(['id_pegawai' => 'Pegawai ini sudah digaji untuk periode tersebut.']);
            }
            throw $e;
        }

        return redirect()->route('gaji.slip', $penggajian)
            ->with('sukses', 'Gaji dicatat dan saldo dompet berkurang. Slip gaji siap dicetak.');
    }

    public function slip(Request $request, Penggajian $gaji)
    {
        $this->pastikanAkses($request, $gaji);

        return view('gaji.slip', ['gaji' => $gaji->load(['pegawai', 'toko', 'dompet', 'user'])]);
    }

    /** Data gaji tidak dapat diubah: bila salah, hapus (saldo dikembalikan) lalu catat ulang. */
    public function destroy(Request $request, Penggajian $gaji, DompetService $dompet)
    {
        $this->pastikanAkses($request, $gaji);

        $dikembalikan = DB::transaction(function () use ($gaji, $dompet, $request) {
            $pembatalan = $dompet->batalkan('gaji', $gaji->id_gaji, $request->user()->id_user);
            $gaji->delete();

            return $pembatalan !== null;
        });

        return redirect()->route('gaji.index')->with('sukses', $dikembalikan
            ? 'Data gaji dihapus dan saldo dompet dikembalikan.'
            : 'Data gaji dihapus.');
    }

    // ---------------------------------------------------------------- internal

    private function pastikanAkses(Request $request, Penggajian $gaji): void
    {
        abort_unless((int) $gaji->id_toko === (int) $request->user()->id_toko, 403);
    }

    /** Rupiah -> sen (integer), supaya hitungan tidak kena selisih pembulatan desimal. */
    private function sen(float|int|string $jumlah): int
    {
        return (int) round(((float) $jumlah) * 100);
    }

    private function rupiah(int $sen): string
    {
        return number_format($sen / 100, 2, '.', '');
    }
}
