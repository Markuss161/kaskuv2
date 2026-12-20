<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exceptions\SaldoTidakCukupException;
use App\Models\DetailPembelian;
use App\Models\Dompet;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\Supplier;
use App\Services\DompetService;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PembelianController extends Controller
{
    public function index(Request $request)
    {
        $pembelian = Pembelian::with(['supplier', 'user'])
            ->where('id_toko', $request->user()->id_toko)
            ->when($request->dari, fn ($q, $v) => $q->whereDate('tanggal', '>=', $v))
            ->when($request->sampai, fn ($q, $v) => $q->whereDate('tanggal', '<=', $v))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_pembelian')
            ->paginate(15)
            ->withQueryString();

        return view('pembelian.index', compact('pembelian'));
    }

    public function create(Request $request)
    {
        $idToko = (int) $request->user()->id_toko;
        Dompet::buatUntukToko($idToko);       // jaga-jaga untuk toko lama

        return view('pembelian.create', [
            'dompet'   => Dompet::milikToko($idToko)->orderBy('jenis')->get(),
            'supplier' => Supplier::orderBy('nama_supplier')->get(),
            'produk'   => Produk::where('status', 'aktif')->orderBy('nama_produk')->get(),
        ]);
    }

    public function store(Request $request, StokService $stok, DompetService $dompetSvc)
    {
        // id_toko selalu dari akun yang login, bukan dari input form.
        $request->merge(['id_toko' => $request->user()->id_toko]);

        $data = $request->validate([
            'id_toko'     => ['required', Rule::exists('toko', 'id_toko')->where('status', 'aktif')],
            'id_supplier' => ['required', 'exists:supplier,id_supplier'],
            'id_dompet'   => ['required', Rule::exists('dompet', 'id_dompet')->where('id_toko', $request->id_toko)],
            'tanggal'     => ['required', 'date', 'before_or_equal:today'],
            'no_faktur'   => ['required', 'string', 'max:40',
                Rule::unique('pembelian', 'no_faktur')->where('id_toko', $request->id_toko)],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.id_produk'    => ['required', 'distinct',
                Rule::exists('produk', 'id_produk')->where('status', 'aktif')],
            'items.*.jumlah'       => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.harga_beli'   => ['required', 'numeric', 'gt:0'],
        ], [
            'id_toko.exists'             => 'Toko akun Anda tidak valid atau tidak aktif.',
            'id_dompet.required'         => 'Pilih dompet sumber pembayaran.',
            'id_dompet.exists'           => 'Dompet tidak valid untuk toko Anda.',
            'no_faktur.unique'           => 'Nomor faktur ini sudah tercatat untuk toko tersebut.',
            'items.required'             => 'Tambahkan minimal satu produk.',
            'items.*.id_produk.required' => 'Pilih produk di setiap baris.',
            'items.*.id_produk.distinct' => 'Produk yang sama tidak boleh muncul dua kali.',
            'items.*.id_produk.exists'   => 'Ada produk yang tidak valid atau nonaktif.',
            'items.*.jumlah.min'         => 'Jumlah harus lebih dari 0.',
            'items.*.harga_beli.gt'      => 'Harga beli harus lebih dari 0.',
        ]);

        $userId = $request->user()->id_user;
        $produkRugi = [];

        try {
            $pembelian = DB::transaction(function () use ($data, $userId, $stok, $dompetSvc, &$produkRugi) {
                // Total dihitung ulang di server, bukan dipercaya dari browser.
                $total = round(collect($data['items'])
                    ->sum(fn ($it) => $it['jumlah'] * $it['harga_beli']), 2);

                $pembelian = Pembelian::create([
                    'no_faktur'   => $data['no_faktur'],
                    'tanggal'     => $data['tanggal'],
                    'id_toko'     => $data['id_toko'],
                    'id_supplier' => $data['id_supplier'],
                    'id_user'     => $userId,
                    'id_dompet'   => $data['id_dompet'],
                    'total'       => $total,
                ]);

                foreach ($data['items'] as $it) {
                    DetailPembelian::create([
                        'id_pembelian' => $pembelian->id_pembelian,
                        'id_produk'    => $it['id_produk'],
                        'harga_beli'   => $it['harga_beli'],
                        'jumlah'       => $it['jumlah'],
                        'subtotal'     => $it['jumlah'] * $it['harga_beli'],
                    ]);

                    // Tambah stok + catat riwayat_stok lewat StokService.
                    $stok->tambah($data['id_toko'], $it['id_produk'], $it['jumlah'],
                        'pembelian', $pembelian->id_pembelian, $userId);

                    // Harga beli terakhir.
                    $produk = Produk::find($it['id_produk']);
                    $produk->update(['harga_beli' => $it['harga_beli']]);
                    if ($produk->harga_jual <= $produk->harga_beli) {
                        $produkRugi[] = $produk->nama_produk;
                    }
                }

                // Bayar dari dompet pilihan: saldo dikunci & dicek; kurang = seluruh pembelian dibatalkan.
                $dompetSvc->kurangi($data['id_dompet'], $total, 'pembelian', $pembelian->id_pembelian, $userId,
                    "Pembelian {$data['no_faktur']}");

                return $pembelian;
            });
        } catch (SaldoTidakCukupException $e) {
            return back()->withInput()->withErrors(['id_dompet' => $e->getMessage()]);
        }

        $redirect = redirect()->route('pembelian.show', $pembelian)
            ->with('sukses', 'Pembelian dicatat, stok bertambah, dan saldo dompet berkurang.');

        if ($produkRugi) {
            $redirect->with('peringatan',
                'Harga jual belum di atas harga beli baru untuk: ' . implode(', ', $produkRugi) . '.');
        }

        return $redirect;
    }

    public function show(Request $request, Pembelian $pembelian)
    {
        abort_if((int) $pembelian->id_toko !== (int) $request->user()->id_toko, 403);

        $pembelian->load(['toko', 'supplier', 'user', 'dompet', 'detail.produk']);

        return view('pembelian.show', compact('pembelian'));
    }
}
