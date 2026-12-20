<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SaldoTidakCukupException;
use App\Http\Controllers\Controller;
use App\Models\Dompet;
use App\Models\Toko;
use App\Models\TransaksiDompet;
use App\Services\DompetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DompetController extends Controller
{
    /**
     * Saldo dan riwayat dompet.
     * Admin: dompet tokonya. Super Admin: dompet pribadinya, atau dompet salah satu toko (?toko=ID).
     */
    public function index(Request $request)
    {
        $request->validate([
            'toko'   => ['nullable', 'integer'],
            'dompet' => ['nullable', 'integer'],
            'jenis'  => ['nullable', Rule::in(array_keys(TransaksiDompet::LABEL))],
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $me       = $request->user();
        $tokoList = collect();
        $toko     = null;

        if ($me->isSuperadmin()) {
            $tokoList = Toko::orderBy('nama_toko')->get();
            $toko     = $request->filled('toko') ? Toko::findOrFail($request->toko) : null;
        } else {
            $toko = $me->toko;
        }

        if ($toko) {
            Dompet::buatUntukToko($toko->id_toko);       // jaga-jaga untuk toko lama
            $dompet = Dompet::milikToko($toko->id_toko);
        } else {
            Dompet::pastikanSuperadmin();
            $dompet = Dompet::milikSuperadmin();
        }
        $dompet = $dompet->orderBy('jenis')->get();

        $riwayat = TransaksiDompet::with(['dompet', 'user'])
            ->whereIn('id_dompet', $dompet->pluck('id_dompet'))
            ->when($request->dompet, fn ($q, $v) => $q->where('id_dompet', $v))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis_transaksi', $v))
            ->when($request->dari, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->paginate(20)
            ->withQueryString();

        return view('dompet.index', compact('dompet', 'riwayat', 'tokoList', 'toko'));
    }

    /** Penyesuaian saldo (saldo awal / koreksi) oleh Super Admin. Keterangan wajib. */
    public function sesuaikan(Request $request, Dompet $dompet, DompetService $service)
    {
        $data = $request->validate([
            'arah'       => ['required', Rule::in(['tambah', 'kurangi'])],
            'jumlah'     => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'jumlah.gt'           => 'Jumlah harus lebih dari 0.',
            'keterangan.required' => 'Keterangan penyesuaian wajib diisi.',
        ]);

        $selisih = $data['arah'] === 'kurangi' ? -$data['jumlah'] : $data['jumlah'];

        try {
            $service->sesuaikan($dompet->id_dompet, $selisih, $data['keterangan'], $request->user()->id_user);
        } catch (SaldoTidakCukupException $e) {
            return back()->withErrors(['jumlah' => $e->getMessage()])->withInput();
        }

        return redirect()->route('dompet.index', ['toko' => $dompet->id_toko])
            ->with('sukses', 'Saldo dompet disesuaikan.');
    }
}
