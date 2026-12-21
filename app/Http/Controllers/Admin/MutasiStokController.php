<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\StokTidakCukupException;
use App\Http\Controllers\Controller;
use App\Models\MutasiStok;
use App\Models\Produk;
use App\Models\StokToko;
use App\Models\Toko;
use App\Services\MutasiStokService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class MutasiStokController extends Controller
{
    /** Riwayat mutasi. Super Admin: semua. Admin: mutasi yang melibatkan tokonya. */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(MutasiStok::STATUS))],
            'toko'   => ['nullable', 'integer'],
        ]);

        $me = $request->user();

        $mutasi = MutasiStok::with(['tokoAsal', 'tokoTujuan', 'pengaju'])
            ->when(! $me->isSuperadmin(), fn ($q) => $q->melibatkanToko((int) $me->id_toko))
            ->when($me->isSuperadmin() && $request->toko, fn ($q, $id) => $q->melibatkanToko((int) $id))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_mutasi')
            ->paginate(15)
            ->withQueryString();

        $tokoList = $me->isSuperadmin() ? Toko::orderBy('nama_toko')->get() : collect();

        return view('mutasi.index', compact('mutasi', 'tokoList'));
    }

    public function create(Request $request)
    {
        $me = $request->user();

        // Admin: toko tujuan terkunci ke tokonya, asal = toko aktif lain. Super Admin: bebas (aktif saja).
        $tokoAktif = Toko::where('status', 'aktif')->orderBy('nama_toko')->get();
        $tokoAsal  = $me->isSuperadmin() ? $tokoAktif : $tokoAktif->where('id_toko', '!=', $me->id_toko)->values();
        $tokoTujuan = $me->isSuperadmin() ? $tokoAktif : null;

        $produk = Produk::where('status', 'aktif')->orderBy('nama_produk')->get();

        // Peta stok { id_toko: { id_produk: stok } } untuk acuan di form (hanya yang stoknya > 0).
        $peta = [];
        StokToko::where('stok', '>', 0)->get(['id_toko', 'id_produk', 'stok'])
            ->each(function ($s) use (&$peta) {
                $peta[$s->id_toko][$s->id_produk] = (int) $s->stok;
            });

        return view('mutasi.create', compact('tokoAsal', 'tokoTujuan', 'produk', 'peta'));
    }

    public function store(Request $request, MutasiStokService $service)
    {
        $me = $request->user();

        // Admin: toko tujuan selalu toko akunnya, bukan dari input form.
        if (! $me->isSuperadmin()) {
            $request->merge(['id_toko_tujuan' => (string) $me->id_toko]);
        }

        $aktif = Rule::exists('toko', 'id_toko')->where('status', 'aktif');

        $data = $request->validate([
            'id_toko_asal'      => ['required', 'integer', $aktif, 'different:id_toko_tujuan'],
            'id_toko_tujuan'    => ['required', 'integer', $aktif],
            'keterangan'        => ['nullable', 'string', 'max:255'],
            'items'             => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id_produk' => ['required', 'integer', 'distinct',
                                    Rule::exists('produk', 'id_produk')->where('status', 'aktif')],
            'items.*.jumlah'    => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'id_toko_asal.required'      => 'Pilih toko asal.',
            'id_toko_asal.exists'        => 'Toko asal tidak ditemukan atau tidak aktif.',
            'id_toko_asal.different'     => 'Toko asal dan tujuan harus berbeda.',
            'id_toko_tujuan.required'    => 'Pilih toko tujuan.',
            'id_toko_tujuan.exists'      => 'Toko tujuan tidak ditemukan atau tidak aktif.',
            'items.required'             => 'Pilih minimal satu produk.',
            'items.min'                  => 'Pilih minimal satu produk.',
            'items.*.id_produk.required' => 'Pilih produk pada setiap baris.',
            'items.*.id_produk.exists'   => 'Ada produk yang tidak ditemukan atau sudah nonaktif.',
            'items.*.id_produk.distinct' => 'Produk yang sama tidak boleh muncul dua kali.',
            'items.*.jumlah.min'         => 'Jumlah minimal 1.',
        ]);

        try {
            // Pasangan toko yang tidak diizinkan -> AuthorizationException -> halaman 403.
            $mutasi = $service->buat($me, (int) $data['id_toko_asal'], (int) $data['id_toko_tujuan'],
                $data['items'], $data['keterangan'] ?? null);
        } catch (StokTidakCukupException|InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['stok' => $e->getMessage()]);
        }

        return redirect()->route('mutasi.show', $mutasi)->with('sukses', $mutasi->menunggu()
            ? 'Permintaan mutasi diajukan dan menunggu persetujuan Super Admin. Stok belum berubah.'
            : 'Mutasi stok berhasil dan stok kedua toko diperbarui.');
    }

    public function show(Request $request, MutasiStok $mutasi)
    {
        $me = $request->user();

        abort_unless(
            $me->isSuperadmin()
                || (int) $mutasi->id_toko_asal === (int) $me->id_toko
                || (int) $mutasi->id_toko_tujuan === (int) $me->id_toko,
            403
        );

        $mutasi->load(['tokoAsal', 'tokoTujuan', 'pengaju', 'penyetuju', 'detail.produk']);

        // Stok saat ini di kedua toko sebagai acuan persetujuan.
        $idProduk = $mutasi->detail->pluck('id_produk');
        $stok = StokToko::whereIn('id_toko', [$mutasi->id_toko_asal, $mutasi->id_toko_tujuan])
            ->whereIn('id_produk', $idProduk)
            ->get()
            ->groupBy('id_toko')
            ->map(fn ($g) => $g->pluck('stok', 'id_produk'));

        $stokAsal   = $stok->get($mutasi->id_toko_asal, collect());
        $stokTujuan = $stok->get($mutasi->id_toko_tujuan, collect());

        return view('mutasi.show', compact('mutasi', 'stokAsal', 'stokTujuan'));
    }

    public function setujui(Request $request, MutasiStok $mutasi, MutasiStokService $service)
    {
        try {
            $service->setujui($mutasi->id_mutasi, $request->user());
        } catch (StokTidakCukupException $e) {
            // Stok tidak ditahan saat Menunggu, jadi bisa saja sudah terpakai. Permintaan tetap Menunggu.
            return back()->withErrors(['stok' => $e->getMessage() . ' Persetujuan dibatalkan; permintaan tetap berstatus Menunggu dan Anda dapat menolaknya.']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('mutasi.show', $mutasi)->with('sukses', 'Mutasi disetujui dan stok dipindahkan.');
    }

    public function tolak(Request $request, MutasiStok $mutasi, MutasiStokService $service)
    {
        $data = $request->validate(['alasan_penolakan' => ['required', 'string', 'max:255']], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $service->tolak($mutasi->id_mutasi, $request->user(), $data['alasan_penolakan']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return redirect()->route('mutasi.show', $mutasi)->with('sukses', 'Permintaan mutasi ditolak.');
    }
}
