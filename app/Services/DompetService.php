<?php

namespace App\Services;

use App\Exceptions\SaldoTidakCukupException;
use App\Models\Dompet;
use App\Models\TransaksiDompet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya pintu untuk mengubah saldo dompet.
 * Setiap perubahan: baris dompet dikunci (lockForUpdate), saldo dicek (tidak boleh negatif),
 * lalu dicatat ke transaksi_dompet. Aman dipanggil di dalam DB::transaction milik pemanggil.
 * Hitungan uang memakai sen (integer) agar tidak kena selisih pembulatan desimal.
 */
class DompetService
{
    private const MASUK  = ['penjualan', 'transfer_masuk'];
    private const KELUAR = ['pembelian', 'biaya', 'gaji', 'transfer_keluar'];
    private const BISA_DIBATALKAN = ['biaya', 'gaji'];

    /** Dompet toko (dibuat bila belum ada). */
    public function dompetToko(int $idToko, string $jenis): Dompet
    {
        $this->periksaJenisDompet($jenis);

        return Dompet::firstOrCreate(['id_toko' => $idToko, 'jenis' => $jenis]);
    }

    /** Dompet milik Super Admin (dibuat bila belum ada). */
    public function dompetSuperadmin(string $jenis): Dompet
    {
        $this->periksaJenisDompet($jenis);
        Dompet::pastikanSuperadmin();

        return Dompet::whereNull('id_toko')->where('jenis', $jenis)->firstOrFail();
    }

    /** Uang masuk (penjualan, transfer_masuk). */
    public function tambah(int $idDompet, float|int|string $jumlah, string $jenis,
                           ?int $referensiId, int $idUser, ?string $keterangan = null): TransaksiDompet
    {
        $this->periksaJenis($jenis, self::MASUK);

        return $this->ubah($idDompet, $this->sen($jumlah, true), $jenis, $referensiId, $idUser, $keterangan);
    }

    /**
     * Uang keluar (pembelian, biaya, gaji, transfer_keluar).
     *
     * @throws SaldoTidakCukupException
     */
    public function kurangi(int $idDompet, float|int|string $jumlah, string $jenis,
                            ?int $referensiId, int $idUser, ?string $keterangan = null): TransaksiDompet
    {
        $this->periksaJenis($jenis, self::KELUAR);

        return $this->ubah($idDompet, -$this->sen($jumlah, true), $jenis, $referensiId, $idUser, $keterangan);
    }

    /**
     * Penyesuaian saldo oleh Super Admin (saldo awal / koreksi). $selisih positif = tambah, negatif = kurangi.
     * Keterangan wajib.
     *
     * @throws SaldoTidakCukupException
     */
    public function sesuaikan(int $idDompet, float|int|string $selisih, string $keterangan, int $idUser): TransaksiDompet
    {
        $keterangan = trim($keterangan);
        if ($keterangan === '') {
            throw new InvalidArgumentException('Keterangan penyesuaian saldo wajib diisi.');
        }

        $sen = $this->sen($selisih);
        if ($sen === 0) {
            throw new InvalidArgumentException('Selisih penyesuaian tidak boleh 0.');
        }

        return $this->ubah($idDompet, $sen, 'penyesuaian', null, $idUser, $keterangan);
    }

    /**
     * Pindahkan uang antar dompet (dipakai modul transfer nanti). Kedua baris dikunci
     * dengan urutan id yang sama agar dua transfer berlawanan arah tidak saling menunggu (deadlock).
     *
     * @throws SaldoTidakCukupException
     */
    public function pindahkan(int $idDompetAsal, int $idDompetTujuan, float|int|string $jumlah,
                              ?int $referensiId, int $idUser, ?string $keterangan = null): void
    {
        if ($idDompetAsal === $idDompetTujuan) {
            throw new InvalidArgumentException('Dompet asal dan tujuan harus berbeda.');
        }
        $sen = $this->sen($jumlah, true);

        DB::transaction(function () use ($idDompetAsal, $idDompetTujuan, $sen, $referensiId, $idUser, $keterangan) {
            $urutan = [$idDompetAsal, $idDompetTujuan];
            sort($urutan);
            foreach ($urutan as $id) {
                Dompet::whereKey($id)->lockForUpdate()->firstOrFail();
            }

            $this->ubah($idDompetAsal, -$sen, 'transfer_keluar', $referensiId, $idUser, $keterangan);
            $this->ubah($idDompetTujuan, $sen, 'transfer_masuk', $referensiId, $idUser, $keterangan);
        });
    }

    /**
     * Batalkan pembayaran biaya/gaji (dipakai saat data dihapus): saldo dikembalikan lewat entri
     * 'pembatalan' sehingga riwayat lama tetap utuh. Satu transaksi hanya dibatalkan satu kali.
     * Mengembalikan null bila tidak ada transaksi dompet untuk dibatalkan (data lama sebelum fitur
     * dompet, atau sudah pernah dibatalkan).
     */
    public function batalkan(string $jenis, int $referensiId, int $idUser): ?TransaksiDompet
    {
        $this->periksaJenis($jenis, self::BISA_DIBATALKAN);

        return DB::transaction(function () use ($jenis, $referensiId, $idUser) {
            $asli = $this->cariBelumDibatalkan($jenis, $referensiId);
            if (! $asli) {
                return null;
            }

            // Kunci dompet dulu, lalu cek ulang: dua penghapusan bersamaan tidak boleh mengembalikan uang dua kali.
            Dompet::whereKey($asli->id_dompet)->lockForUpdate()->firstOrFail();
            if (TransaksiDompet::where('jenis_transaksi', 'pembatalan')
                    ->where('referensi_id', $asli->id_transaksi)->exists()) {
                return null;
            }

            return $this->ubah($asli->id_dompet, abs($this->sen($asli->jumlah)), 'pembatalan',
                $asli->id_transaksi, $idUser, "Pembatalan {$jenis} #{$referensiId}");
        });
    }

    // ---------------------------------------------------------------- internal

    /** @throws SaldoTidakCukupException */
    private function ubah(int $idDompet, int $selisihSen, string $jenis, ?int $referensiId,
                          int $idUser, ?string $keterangan): TransaksiDompet
    {
        return DB::transaction(function () use ($idDompet, $selisihSen, $jenis, $referensiId, $idUser, $keterangan) {
            $dompet   = Dompet::with('toko')->whereKey($idDompet)->lockForUpdate()->firstOrFail();
            $sekarang = $this->sen($dompet->saldo);
            $sesudah  = $sekarang + $selisihSen;

            if ($sesudah < 0) {
                throw new SaldoTidakCukupException($dompet->nama, $sekarang / 100, abs($selisihSen) / 100);
            }

            $dompet->forceFill(['saldo' => $this->rupiah($sesudah)])->save();

            return TransaksiDompet::create([
                'id_dompet'       => $dompet->id_dompet,
                'jenis_transaksi' => $jenis,
                'jumlah'          => $this->rupiah($selisihSen),
                'saldo_sesudah'   => $this->rupiah($sesudah),
                'referensi_id'    => $referensiId,
                'tanggal'         => now(),
                'keterangan'      => $keterangan,
                'id_user'         => $idUser,
            ]);
        });
    }

    private function cariBelumDibatalkan(string $jenis, int $referensiId): ?TransaksiDompet
    {
        return TransaksiDompet::where('jenis_transaksi', $jenis)
            ->where('referensi_id', $referensiId)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('transaksi_dompet as p')
                    ->whereColumn('p.referensi_id', 'transaksi_dompet.id_transaksi')
                    ->where('p.jenis_transaksi', 'pembatalan');
            })
            ->orderByDesc('id_transaksi')
            ->first();
    }

    private function periksaJenis(string $jenis, array $boleh): void
    {
        if (! in_array($jenis, $boleh, true)) {
            throw new InvalidArgumentException("Jenis '{$jenis}' tidak valid untuk operasi ini.");
        }
    }

    private function periksaJenisDompet(string $jenis): void
    {
        if (! in_array($jenis, Dompet::JENIS, true)) {
            throw new InvalidArgumentException("Jenis dompet '{$jenis}' tidak valid.");
        }
    }

    /** Rupiah (boleh desimal) -> sen (integer). */
    private function sen(float|int|string $jumlah, bool $harusPositif = false): int
    {
        $sen = (int) round(((float) $jumlah) * 100);

        if ($harusPositif && $sen < 1) {
            throw new InvalidArgumentException('Jumlah harus lebih dari 0.');
        }

        return $sen;
    }

    private function rupiah(int $sen): string
    {
        return number_format($sen / 100, 2, '.', '');
    }
}
