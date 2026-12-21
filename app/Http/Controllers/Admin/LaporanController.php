<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dompet;
use App\Models\Toko;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Laporan hanya-baca. Super Admin memilih semua toko / satu toko (arus kas: juga dompet Super Admin).
 * Admin selalu terkunci ke tokonya sendiri, apa pun yang dikirim lewat URL.
 */
class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan)
    {
    }

    public function index()
    {
        return redirect()->route('laporan.laba-rugi');
    }

    public function penjualan(Request $request)
    {
        $f = $this->filter($request);

        return view('laporan.penjualan', ['f' => $f] + $this->laporan->penjualan($f['idToko'], $f['dari'], $f['sampai']));
    }

    public function pembelian(Request $request)
    {
        $f = $this->filter($request);

        return view('laporan.pembelian', ['f' => $f] + $this->laporan->pembelian($f['idToko'], $f['dari'], $f['sampai']));
    }

    public function biaya(Request $request)
    {
        $f = $this->filter($request);

        return view('laporan.biaya', ['f' => $f] + $this->laporan->biaya($f['idToko'], $f['dari'], $f['sampai']));
    }

    public function labaRugi(Request $request)
    {
        $f = $this->filter($request);

        return view('laporan.laba-rugi', ['f' => $f, 'lr' => $this->laporan->labaRugi($f['idToko'], $f['dari'], $f['sampai'])]);
    }

    public function arusKas(Request $request)
    {
        $f = $this->filter($request, izinPribadi: true);

        $dompet = Dompet::with('toko')
            ->when($f['toko'] === 'pribadi', fn ($q) => $q->whereNull('id_toko'))
            ->when($f['toko'] === '', fn ($q) => $q->whereNotNull('id_toko'))
            ->when(ctype_digit($f['toko']), fn ($q) => $q->where('id_toko', (int) $f['toko']))
            ->get();

        return view('laporan.arus-kas', ['f' => $f, 'ak' => $this->laporan->arusKas($dompet, $f['dari'], $f['sampai'])]);
    }

    // ---------------------------------------------------------------- internal

    /**
     * Rentang tanggal (default: awal bulan ini sampai hari ini) dan lingkup toko.
     *
     * toko: ''        = semua toko
     *       '<id>'    = satu toko
     *       'pribadi' = dompet Super Admin (hanya arus kas)
     */
    private function filter(Request $request, bool $izinPribadi = false): array
    {
        $me       = $request->user();
        $tokoList = $me->isSuperadmin() ? Toko::orderBy('nama_toko')->get(['id_toko', 'nama_toko']) : collect();

        $boleh = $tokoList->pluck('id_toko')->map(fn ($id) => (string) $id)->all();
        if ($izinPribadi) {
            $boleh[] = 'pribadi';
        }

        $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'toko'   => $me->isSuperadmin() ? ['nullable', Rule::in($boleh)] : ['nullable'],
        ], [
            'dari.date'             => 'Tanggal mulai tidak valid.',
            'sampai.date'           => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            'toko.in'               => 'Pilihan toko tidak valid.',
        ]);

        $dari   = Carbon::parse($request->input('dari') ?: now()->startOfMonth())->startOfDay();
        $sampai = Carbon::parse($request->input('sampai') ?: now())->endOfDay();

        // Admin: toko akunnya saja. Super Admin: sesuai pilihan.
        $toko = $me->isSuperadmin() ? (string) $request->input('toko', '') : (string) $me->id_toko;

        $idToko = match (true) {
            $toko === ''        => Toko::pluck('id_toko')->map(fn ($id) => (int) $id)->all(),
            $toko === 'pribadi' => [],
            default             => [(int) $toko],
        };

        $label = match (true) {
            $toko === ''        => 'Semua toko',
            $toko === 'pribadi' => 'Dompet Super Admin',
            default             => Toko::find((int) $toko)?->nama_toko ?? "Toko #{$toko}",
        };

        return [
            'dari' => $dari, 'sampai' => $sampai, 'toko' => $toko, 'idToko' => $idToko,
            'label' => $label, 'tokoList' => $tokoList, 'izinPribadi' => $izinPribadi,
        ];
    }
}
