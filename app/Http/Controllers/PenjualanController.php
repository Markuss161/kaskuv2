<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukupException;
use App\Models\DetailPenjualan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\Toko;
use App\Models\Dompet;
use App\Services\DompetService;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PenjualanController extends Controller
{
    /** Halaman kasir. */
    public function index(Request $request)
    {
        $keranjangLama = $this->keranjangLama($request, (int) $request->user()->id_toko);

        return view('penjualan.index', compact('keranjangLama'));
    }

    /** Pencarian produk (JSON) beserta stok di toko kasir. */
    public function cari(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $hasil = $this->queryProduk((int) $request->user()->id_toko)
            ->where(function ($w) use ($q) {
                $w->where('produk.nama_produk', 'like', "%{$q}%")
                  ->orWhere('produk.kode_produk', 'like', "%{$q}%");
            })
            ->orderByRaw('produk.kode_produk = ? desc', [$q])   // kode persis (scan barcode) di atas
            ->orderBy('produk.nama_produk')
            ->limit(20)
            ->get();

        return response()->json($hasil);
    }

    /** Simpan transaksi. */
    public function store(Request $request, StokService $stok, DompetService $dompet)
    {
        $me = $request->user();

        $data = $request->validate([
            'items'               => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id_produk'   => ['required', 'integer',
                                      Rule::exists('produk', 'id_produk')->where('status', 'aktif')],
            'items.*.jumlah'      => ['required', 'integer', 'min:1', 'max:100000'],
            'diskon'              => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'metode_bayar'        => ['required', Rule::in(Dompet::JENIS)],
            // Uang bayar hanya diisi untuk tunai; non-tunai selalu dibayar pas sebesar total.
            'bayar'               => ['required_if:metode_bayar,tunai', 'nullable', 'numeric', 'min:0', 'max:9999999999'],
        ], [
            'items.required'            => 'Keranjang masih kosong.',
            'items.min'                 => 'Keranjang masih kosong.',
            'items.*.id_produk.exists'  => 'Ada produk yang tidak ditemukan atau sudah nonaktif.',
            'items.*.jumlah.min'        => 'Jumlah minimal 1.',
            'bayar.required_if'         => 'Uang bayar wajib diisi.',
            'metode_bayar.required'     => 'Pilih metode pembayaran.',
            'metode_bayar.in'           => 'Metode pembayaran tidak valid.',
        ]);

        // Gabungkan baris produk yang sama, urutkan by id_produk
        // (urutan penguncian stok yang konsisten mencegah deadlock antar transaksi).
        $items = collect($data['items'])
            ->groupBy('id_produk')
            ->map(fn ($g, $id) => ['id_produk' => (int) $id, 'jumlah' => (int) $g->sum('jumlah')])
            ->sortKeys()
            ->values();

        // Harga SELALU dari database, bukan dari browser.
        $produk = Produk::whereIn('id_produk', $items->pluck('id_produk'))->get()->keyBy('id_produk');

        $kotor  = round($items->sum(fn ($it) => $produk[$it['id_produk']]->harga_jual * $it['jumlah']), 2);
        $diskon = round((float) ($data['diskon'] ?? 0), 2);
        $metode = $data['metode_bayar'];
        $bayar  = round((float) ($data['bayar'] ?? 0), 2);

        if ($diskon > $kotor) {
            throw ValidationException::withMessages(['diskon' => 'Diskon tidak boleh melebihi total belanja.']);
        }

        $total = round($kotor - $diskon, 2);

        if ($metode === Dompet::NONTUNAI) {
            $bayar = $total;                       // non-tunai: dibayar pas, tanpa kembalian
        }

        if ($bayar < $total) {
            throw ValidationException::withMessages(['bayar' => 'Uang bayar kurang dari total.']);
        }
        try {
            $penjualan = DB::transaction(function () use ($me, $items, $produk, $total, $diskon, $bayar, $metode, $stok, $dompet) {
                // Kunci baris toko: penomoran urut per toko aman dari transaksi bersamaan.
                $toko    = Toko::whereKey($me->id_toko)->lockForUpdate()->firstOrFail();
                $sekarang = now();

                $urut = Penjualan::where('id_toko', $toko->id_toko)
                        ->whereDate('tanggal', $sekarang->toDateString())
                        ->count() + 1;

                $penjualan = Penjualan::create([
                    'no_transaksi' => sprintf('TRX-%s-%s-%03d', $toko->kode_toko, $sekarang->format('Ymd'), $urut),
                    'tanggal'      => $sekarang,
                    'id_toko'      => $toko->id_toko,
                    'id_user'      => $me->id_user,
                    'total'        => $total,
                    'diskon'       => $diskon,
                    'bayar'        => $bayar,
                    'kembalian'    => round($bayar - $total, 2),
                    'metode_bayar' => $metode,
                ]);

                foreach ($items as $it) {
                    $p = $produk[$it['id_produk']];

                    DetailPenjualan::create([
                        'id_penjualan' => $penjualan->id_penjualan,
                        'id_produk'    => $p->id_produk,
                        'harga_beli'   => $p->harga_beli,
                        'harga_jual'   => $p->harga_jual,
                        'jumlah'       => $it['jumlah'],
                        'subtotal'     => round($p->harga_jual * $it['jumlah'], 2),
                    ]);

                    // Kunci stok, cek cukup, kurangi, catat riwayat_stok.
                    $stok->kurangi($toko->id_toko, $p->id_produk, $it['jumlah'],
                        'penjualan', $penjualan->id_penjualan, $me->id_user);
                }
                                // Uang masuk ke dompet toko sesuai metode bayar: sebesar total (kembalian tidak dihitung).
                if ($total > 0) {
                    $dompet->tambah($dompet->dompetToko($toko->id_toko, $metode)->id_dompet, $total,
                        'penjualan', $penjualan->id_penjualan, $me->id_user);
                }
                return $penjualan;
            });
        } catch (StokTidakCukupException $e) {
            // Transaksi di-rollback otomatis; keranjang dikembalikan ke halaman kasir.
            return back()->withInput()->withErrors(['stok' => $e->getMessage()]);
        }

        return redirect()->route('penjualan.struk', $penjualan)
                        ->with('sukses', $penjualan->metode_bayar === Dompet::NONTUNAI
                ? 'Transaksi tersimpan. Pembayaran non-tunai.'
                : 'Transaksi tersimpan. Kembalian: Rp ' . number_format($penjualan->kembalian, 0, ',', '.'));
    }

    /** Struk (juga dipakai sebagai detail transaksi). */
    public function struk(Request $request, Penjualan $penjualan)
    {
        $this->pastikanAkses($request, $penjualan);
        $penjualan->load(['toko', 'user', 'detail.produk']);

        return view('penjualan.struk', compact('penjualan'));
    }

    /** Riwayat penjualan. */
    public function riwayat(Request $request)
    {
        $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $me     = $request->user();
        $tokoId = $me->isSuperadmin() ? ($request->query('toko') ?: null) : $me->id_toko;

        $query = Penjualan::with(['toko', 'user'])
            ->when($tokoId, fn ($q, $id) => $q->where('id_toko', $id))
            ->when($request->dari, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->when($request->no, fn ($q, $v) => $q->where('no_transaksi', 'like', "%{$v}%"));

        $ringkasan = (clone $query)->toBase()
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total), 0) as omzet')
            ->first();

        $penjualan = $query->orderByDesc('tanggal')->orderByDesc('id_penjualan')
            ->paginate(20)->withQueryString();

        $tokoList = $me->isSuperadmin() ? Toko::orderBy('nama_toko')->get() : collect();

        return view('penjualan.riwayat', compact('penjualan', 'ringkasan', 'tokoList'));
    }

    // ---------------------------------------------------------------- internal

    private function pastikanAkses(Request $request, Penjualan $penjualan): void
    {
        $me = $request->user();

        abort_unless($me->isSuperadmin() || (int) $penjualan->id_toko === (int) $me->id_toko, 403);
    }

    /** Produk aktif + stok di satu toko. */
    private function queryProduk(int $idToko)
    {
        return DB::table('produk')
            ->leftJoin('stok_toko', function ($j) use ($idToko) {
                $j->on('stok_toko.id_produk', '=', 'produk.id_produk')
                  ->where('stok_toko.id_toko', '=', $idToko);
            })
            ->where('produk.status', 'aktif')
            ->select('produk.id_produk', 'produk.kode_produk', 'produk.nama_produk',
                     'produk.satuan', 'produk.harga_jual',
                     DB::raw('COALESCE(stok_toko.stok, 0) as stok'));
    }

    /** Isi keranjang dari input lama (setelah validasi/stok gagal) agar kasir tidak mengulang. */
    private function keranjangLama(Request $request, int $idToko): array
    {
        $lama = collect(old('items', []))
            ->filter(fn ($i) => isset($i['id_produk'], $i['jumlah']));

        if ($lama->isEmpty()) {
            return [];
        }

        $produk = $this->queryProduk($idToko)
            ->whereIn('produk.id_produk', $lama->pluck('id_produk'))
            ->get()->keyBy('id_produk');

        return $lama->map(function ($i) use ($produk) {
            $p = $produk->get($i['id_produk']);

            return $p ? ((array) $p + ['jumlah' => (int) $i['jumlah']]) : null;
        })->filter()->values()->all();
    }
}
