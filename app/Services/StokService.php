<?php

namespace App\Services;

use App\Exceptions\StokTidakCukupException;
use App\Models\Produk;
use App\Models\RiwayatStok;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya pintu untuk mengubah stok_toko.
 * Setiap perubahan: baris stok dikunci (lockForUpdate), stok dicek, lalu dicatat ke riwayat_stok.
 * Aman dipanggil di dalam DB::transaction milik pemanggil (transaksi bersarang).
 */
class StokService
{
    private const JENIS_MASUK  = ['pembelian', 'mutasi_masuk', 'penyesuaian'];
    private const JENIS_KELUAR = ['penjualan', 'mutasi_keluar', 'penyesuaian'];

    public function tambah(int $idToko, int $idProduk, int $jumlah, string $jenis,
                           ?int $referensiId, int $idUser): void
    {
        $this->periksa($jumlah, $jenis, self::JENIS_MASUK);

        DB::transaction(function () use ($idToko, $idProduk, $jumlah, $jenis, $referensiId, $idUser) {
            $this->pastikanBaris($idToko, $idProduk);
            $baris = $this->kunci($idToko, $idProduk);

            $baru = (int) $baris->stok + $jumlah;
            $this->simpan($idToko, $idProduk, $baru);
            $this->catat($idToko, $idProduk, $jenis, $jumlah, $baru, $referensiId, $idUser);
        });
    }

    /** @throws StokTidakCukupException */
    public function kurangi(int $idToko, int $idProduk, int $jumlah, string $jenis,
                            ?int $referensiId, int $idUser): void
    {
        $this->periksa($jumlah, $jenis, self::JENIS_KELUAR);

        DB::transaction(function () use ($idToko, $idProduk, $jumlah, $jenis, $referensiId, $idUser) {
            $baris    = $this->kunci($idToko, $idProduk);
            $tersedia = (int) ($baris->stok ?? 0);

            if ($tersedia < $jumlah) {
                $nama = Produk::find($idProduk)?->nama_produk ?? "#{$idProduk}";
                throw new StokTidakCukupException($nama, $tersedia, $jumlah);
            }

            $baru = $tersedia - $jumlah;
            $this->simpan($idToko, $idProduk, $baru);
            $this->catat($idToko, $idProduk, $jenis, -$jumlah, $baru, $referensiId, $idUser);
        });
    }

    /**
     * Pindahkan stok antar toko (dipakai modul mutasi nanti).
     * Kedua baris dikunci dengan urutan id_toko yang sama agar dua mutasi
     * berlawanan arah (A->B dan B->A) tidak saling menunggu (deadlock).
     *
     * @throws StokTidakCukupException
     */
    public function pindahkan(int $idTokoAsal, int $idTokoTujuan, int $idProduk, int $jumlah,
                              ?int $referensiId, int $idUser): void
    {
        if ($idTokoAsal === $idTokoTujuan) {
            throw new InvalidArgumentException('Toko asal dan tujuan harus berbeda.');
        }

        DB::transaction(function () use ($idTokoAsal, $idTokoTujuan, $idProduk, $jumlah, $referensiId, $idUser) {
            $this->pastikanBaris($idTokoAsal, $idProduk);
            $this->pastikanBaris($idTokoTujuan, $idProduk);

            $urutan = [$idTokoAsal, $idTokoTujuan];
            sort($urutan);
            foreach ($urutan as $idToko) {
                $this->kunci($idToko, $idProduk);
            }

            $this->kurangi($idTokoAsal, $idProduk, $jumlah, 'mutasi_keluar', $referensiId, $idUser);
            $this->tambah($idTokoTujuan, $idProduk, $jumlah, 'mutasi_masuk', $referensiId, $idUser);
        });
    }

    // ---------------------------------------------------------------- internal

    private function periksa(int $jumlah, string $jenis, array $jenisBoleh): void
    {
        if ($jumlah < 1) {
            throw new InvalidArgumentException('Jumlah harus lebih dari 0.');
        }
        if (! in_array($jenis, $jenisBoleh, true)) {
            throw new InvalidArgumentException("Jenis '{$jenis}' tidak valid untuk operasi ini.");
        }
    }

    private function pastikanBaris(int $idToko, int $idProduk): void
    {
        DB::table('stok_toko')->insertOrIgnore([
            'id_toko' => $idToko, 'id_produk' => $idProduk, 'stok' => 0, 'stok_minimum' => 0,
        ]);
    }

    private function kunci(int $idToko, int $idProduk): ?object
    {
        return DB::table('stok_toko')
            ->where('id_toko', $idToko)->where('id_produk', $idProduk)
            ->lockForUpdate()->first();
    }

    private function simpan(int $idToko, int $idProduk, int $stokBaru): void
    {
        DB::table('stok_toko')
            ->where('id_toko', $idToko)->where('id_produk', $idProduk)
            ->update(['stok' => $stokBaru]);
    }

    private function catat(int $idToko, int $idProduk, string $jenis, int $jumlah,
                           int $stokSesudah, ?int $referensiId, int $idUser): void
    {
        RiwayatStok::create([
            'id_toko'      => $idToko,
            'id_produk'    => $idProduk,
            'jenis'        => $jenis,
            'jumlah'       => $jumlah,
            'stok_sesudah' => $stokSesudah,
            'referensi_id' => $referensiId,
            'tanggal'      => now(),
            'id_user'      => $idUser,
        ]);
    }
}
