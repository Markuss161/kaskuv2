<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SaldoTidakCukupException;
use App\Http\Controllers\Controller;
use App\Models\Dompet;
use App\Models\TransferDompet;
use App\Services\TransferDompetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class TransferDompetController extends Controller
{
    /** Super Admin: semua transfer. Admin: transfer yang melibatkan dompet tokonya. */
    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::in(array_keys(TransferDompet::STATUS))]]);

        $me = $request->user();

        $transfer = TransferDompet::with(['dompetAsal.toko', 'dompetTujuan.toko', 'pengaju'])
            ->when(! $me->isSuperadmin(), fn ($q) => $q->melibatkanToko((int) $me->id_toko))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transfer')
            ->paginate(15)
            ->withQueryString();

        return view('transfer.index', compact('transfer'));
    }

    public function create(Request $request)
    {
        $me = $request->user();
        Dompet::pastikanSuperadmin();

        if ($me->isSuperadmin()) {
            $asal   = Dompet::with('toko')->orderBy('id_toko')->orderBy('jenis')->get();
            $tujuan = $asal;
        } else {
            Dompet::buatUntukToko((int) $me->id_toko);
            $asal   = Dompet::with('toko')->milikToko((int) $me->id_toko)->orderBy('jenis')->get();
            // Tujuan: dompet toko sendiri atau dompet Super Admin (setoran).
            $tujuan = $asal->concat(Dompet::with('toko')->milikSuperadmin()->orderBy('jenis')->get());
        }

        return view('transfer.create', compact('asal', 'tujuan'));
    }

    public function store(Request $request, TransferDompetService $service)
    {
        $data = $request->validate([
            'id_dompet_asal'   => ['required', 'integer', 'exists:dompet,id_dompet'],
            'id_dompet_tujuan' => ['required', 'integer', 'exists:dompet,id_dompet', 'different:id_dompet_asal'],
            'jumlah'           => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'keterangan'       => ['nullable', 'string', 'max:255'],
        ], [
            'id_dompet_asal.required'    => 'Pilih dompet asal.',
            'id_dompet_tujuan.required'  => 'Pilih dompet tujuan.',
            'id_dompet_tujuan.different' => 'Dompet asal dan tujuan harus berbeda.',
            'jumlah.gt'                  => 'Jumlah harus lebih dari 0.',
        ]);

        try {
            // Pasangan dompet yang tidak diizinkan -> AuthorizationException -> halaman 403.
            $transfer = $service->buat($request->user(), (int) $data['id_dompet_asal'],
                (int) $data['id_dompet_tujuan'], $data['jumlah'], $data['keterangan'] ?? null);
        } catch (SaldoTidakCukupException $e) {
            return back()->withInput()->withErrors(['jumlah' => $e->getMessage()]);
        }

        return redirect()->route('transfer.show', $transfer)->with('sukses', $transfer->menunggu()
            ? 'Setoran diajukan dan menunggu persetujuan Super Admin. Saldo belum berubah.'
            : 'Transfer berhasil dan saldo dompet diperbarui.');
    }

    public function show(Request $request, TransferDompet $transfer)
    {
        $transfer->load(['dompetAsal.toko', 'dompetTujuan.toko', 'pengaju', 'penyetuju']);

        $me = $request->user();
        abort_unless(
            $me->isSuperadmin()
                || (int) $transfer->dompetAsal->id_toko === (int) $me->id_toko
                || (int) $transfer->dompetTujuan->id_toko === (int) $me->id_toko,
            403
        );

        return view('transfer.show', compact('transfer'));
    }

    public function setujui(Request $request, TransferDompet $transfer, TransferDompetService $service)
    {
        try {
            $service->setujui($transfer->id_transfer, $request->user());
        } catch (SaldoTidakCukupException $e) {
            // Saldo tidak ditahan saat Menunggu, jadi bisa saja sudah terpakai. Permintaan tetap Menunggu.
            return back()->withErrors(['saldo' => $e->getMessage() . ' Permintaan tetap berstatus Menunggu; Anda dapat menolaknya.']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('transfer.show', $transfer)->with('sukses', 'Setoran disetujui dan saldo dipindahkan.');
    }

    public function tolak(Request $request, TransferDompet $transfer, TransferDompetService $service)
    {
        $data = $request->validate(['alasan_penolakan' => ['required', 'string', 'max:255']], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $service->tolak($transfer->id_transfer, $request->user(), $data['alasan_penolakan']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('transfer.show', $transfer)->with('sukses', 'Setoran ditolak.');
    }
}
