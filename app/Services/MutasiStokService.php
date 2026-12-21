<?php

namespace App\Services;

use App\Exceptions\StokTidakCukupException;
use App\Models\DetailMutasiStok;
use App\Models\MutasiStok;
use App\Models\Produk;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Alur mutasi stok antar toko.
 *  - Admin mengajukan (toko tujuan = tokonya)           -> status Menunggu, stok belum berubah.
 *  - Super Admin menyetujui / menolak permintaan        -> stok berpindah hanya saat disetujui.
 *  - Super Admin menginisiasi langsung                  -> langsung Disetujui, stok berpindah.
 * Stok hanya diubah lewat StokService::pindahkan (baris stok dikunci, dicatat ke riwayat_stok).
 * Mutasi bukan pembelian/penjualan sehingga tidak mempengaruhi laba rugi maupun dompet.
 */
class MutasiStokService
{
    public function __construct(private StokService $stok)
    {
    }

    /**
     * Admin: ajukan permintaan (toko tujuan wajib toko Admin). Super Admin: inisiasi langsung.
     *
     * @param  array<int, array{id_produk:int|string, jumlah:int|string}>  $items
     *
     * @throws AuthorizationException    peran/toko tidak berhak
     * @throws StokTidakCukupException   stok toko asal kurang
     * @throws InvalidArgumentException  toko/produk/jumlah tidak valid
     */
    public function buat(User $user, int $idTokoAsal, int $idTokoTujuan, array $items, ?string $keterangan = null): MutasiStok
    {
        if ($idTokoAsal === $idTokoTujuan) {
            throw new InvalidArgumentException('Toko asal dan tujuan harus berbeda.');
        }

        $langsung = $this->langsungDisetujui($user, $idTokoTujuan);
        $items    = $this->rapikan($items);
        $this->pastikanTokoAktif($idTokoAsal, $idTokoTujuan);
        $this->pastikanProdukAktif($items);

        // Tidak masuk akal diajukan bila stok toko asal memang sudah kurang (dicek ulang saat persetujuan).
        $this->periksaStokAsal($idTokoAsal, $items);

        // Nomor dibuat dari hitungan hari ini; bila bentrok dengan transaksi bersamaan
        // (unique index no_mutasi), ulangi dengan nomor baru.
        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(fn () => $this->simpan($user, $idTokoAsal, $idTokoTujuan, $items, $keterangan, $langsung));
            } catch (QueryException $e) {
                if ($coba >= 5 || $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }
    }

    /**
     * Super Admin menyetujui: stok toko asal diperiksa ulang, lalu dipindahkan dalam satu transaksi.
     * Bila stok kurang, semuanya dibatalkan dan permintaan tetap Menunggu.
     *
     * @throws AuthorizationException
     * @throws StokTidakCukupException
     * @throws InvalidArgumentException sudah diproses / toko nonaktif
     */
    public function setujui(int $idMutasi, User $user): MutasiStok
    {
        $this->hanyaSuperadmin($user);

        return DB::transaction(function () use ($idMutasi, $user) {
            $mutasi = MutasiStok::whereKey($idMutasi)->lockForUpdate()->firstOrFail();
            $this->pastikanMenunggu($mutasi);
            $this->pastikanTokoAktif($mutasi->id_toko_asal, $mutasi->id_toko_tujuan);

            $this->pindahkanSemua($mutasi, $user->id_user);

            $mutasi->update([
                'status'            => MutasiStok::DISETUJUI,
                'id_user_penyetuju' => $user->id_user,
                'tanggal_proses'    => now(),
            ]);

            return $mutasi;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws InvalidArgumentException alasan kosong / sudah diproses
     */
    public function tolak(int $idMutasi, User $user, string $alasan): MutasiStok
    {
        $this->hanyaSuperadmin($user);

        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($idMutasi, $user, $alasan) {
            $mutasi = MutasiStok::whereKey($idMutasi)->lockForUpdate()->firstOrFail();
            $this->pastikanMenunggu($mutasi);

            $mutasi->update([
                'status'            => MutasiStok::DITOLAK,
                'alasan_penolakan'  => Str::limit($alasan, 255, ''),
                'id_user_penyetuju' => $user->id_user,
                'tanggal_proses'    => now(),
            ]);

            return $mutasi;
        });
    }

    // ---------------------------------------------------------------- internal

    private function simpan(User $user, int $asal, int $tujuan, array $items,
                            ?string $keterangan, bool $langsung): MutasiStok
    {
        $mutasi = MutasiStok::create([
            'no_mutasi'         => $this->nomorBaru(),
            'tanggal'           => now(),
            'id_toko_asal'      => $asal,
            'id_toko_tujuan'    => $tujuan,
            'id_user_pengaju'   => $user->id_user,
            'status'            => $langsung ? MutasiStok::DISETUJUI : MutasiStok::MENUNGGU,
            'id_user_penyetuju' => $langsung ? $user->id_user : null,
            'tanggal_proses'    => $langsung ? now() : null,
            'keterangan'        => $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null,
        ]);

        foreach ($items as $it) {
            DetailMutasiStok::create([
                'id_mutasi' => $mutasi->id_mutasi,
                'id_produk' => $it['id_produk'],
                'jumlah'    => $it['jumlah'],
            ]);
        }

        if ($langsung) {
            $this->pindahkanSemua($mutasi, $user->id_user);
        }

        return $mutasi;
    }

    /** Pindahkan semua baris detail. Urutan id_produk tetap agar penguncian stok konsisten (tanpa deadlock). */
    private function pindahkanSemua(MutasiStok $mutasi, int $idUser): void
    {
        $detail = DetailMutasiStok::where('id_mutasi', $mutasi->id_mutasi)->orderBy('id_produk')->get();

        foreach ($detail as $d) {
            $this->stok->pindahkan((int) $mutasi->id_toko_asal, (int) $mutasi->id_toko_tujuan,
                (int) $d->id_produk, (int) $d->jumlah, $mutasi->id_mutasi, $idUser);
        }
    }

    /** @return bool true = langsung disetujui (Super Admin); false = harus menunggu (Admin) */
    private function langsungDisetujui(User $user, int $idTokoTujuan): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        if (! $user->isAdmin() || ! $user->id_toko) {
            throw new AuthorizationException('Anda tidak berhak mengajukan mutasi stok.');
        }

        if ((int) $user->id_toko !== $idTokoTujuan) {
            throw new AuthorizationException('Permintaan mutasi hanya dapat ditujukan ke toko Anda sendiri.');
        }

        return false;
    }

    /**
     * Gabungkan baris produk yang sama, buang yang tidak valid, urutkan menurut id_produk.
     *
     * @return array<int, array{id_produk:int, jumlah:int}>
     */
    private function rapikan(array $items): array
    {
        $hasil = collect($items)
            ->map(fn ($it) => ['id_produk' => (int) ($it['id_produk'] ?? 0), 'jumlah' => (int) ($it['jumlah'] ?? 0)])
            ->groupBy('id_produk')
            ->map(fn ($g, $id) => ['id_produk' => (int) $id, 'jumlah' => (int) $g->sum('jumlah')])
            ->sortKeys()
            ->values();

        if ($hasil->isEmpty()) {
            throw new InvalidArgumentException('Pilih minimal satu produk.');
        }
        foreach ($hasil as $it) {
            if ($it['id_produk'] < 1 || $it['jumlah'] < 1) {
                throw new InvalidArgumentException('Produk dan jumlah (minimal 1) harus diisi dengan benar.');
            }
        }

        return $hasil->all();
    }

    private function pastikanTokoAktif(int $idAsal, int $idTujuan): void
    {
        $aktif = Toko::whereIn('id_toko', [$idAsal, $idTujuan])->where('status', 'aktif')->count();

        if ($aktif !== 2) {
            throw new InvalidArgumentException('Toko asal dan toko tujuan harus aktif.');
        }
    }

    private function pastikanProdukAktif(array $items): void
    {
        $ids   = array_column($items, 'id_produk');
        $aktif = Produk::whereIn('id_produk', $ids)->where('status', 'aktif')->count();

        if ($aktif !== count($ids)) {
            throw new InvalidArgumentException('Ada produk yang tidak ditemukan atau sudah nonaktif.');
        }
    }

    /** Pemeriksaan awal (tanpa kunci) agar pengajuan yang pasti gagal ditolak lebih awal. */
    private function periksaStokAsal(int $idTokoAsal, array $items): void
    {
        $stok = DB::table('stok_toko')
            ->where('id_toko', $idTokoAsal)
            ->whereIn('id_produk', array_column($items, 'id_produk'))
            ->pluck('stok', 'id_produk');

        foreach ($items as $it) {
            $tersedia = (int) ($stok[$it['id_produk']] ?? 0);
            if ($tersedia < $it['jumlah']) {
                $nama = Produk::find($it['id_produk'])?->nama_produk ?? "#{$it['id_produk']}";
                throw new StokTidakCukupException($nama, $tersedia, $it['jumlah']);
            }
        }
    }

    private function hanyaSuperadmin(User $user): void
    {
        if (! $user->isSuperadmin()) {
            throw new AuthorizationException('Hanya Super Admin yang dapat memproses permintaan mutasi stok.');
        }
    }

    private function pastikanMenunggu(MutasiStok $mutasi): void
    {
        if (! $mutasi->menunggu()) {
            throw new InvalidArgumentException("Mutasi {$mutasi->no_mutasi} sudah diproses ({$mutasi->status_label}).");
        }
    }

    private function nomorBaru(): string
    {
        $urut = MutasiStok::whereDate('tanggal', now()->toDateString())->count() + 1;

        return sprintf('MTS-%s-%03d', now()->format('Ymd'), $urut);
    }
}
