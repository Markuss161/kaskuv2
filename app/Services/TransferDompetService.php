<?php

namespace App\Services;

use App\Exceptions\SaldoTidakCukupException;
use App\Models\Dompet;
use App\Models\TransferDompet;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Aturan transfer antar dompet:
 *  - Super Admin: dompet mana pun ke dompet mana pun, langsung berhasil.
 *  - Admin: dari dompet tokonya ke dompet lain tokonya, langsung berhasil.
 *  - Admin: dari dompet tokonya ke dompet Super Admin (setoran), berstatus Menunggu sampai disetujui.
 *  - Selain itu ditolak (403).
 * Saldo tidak ditahan saat Menunggu; saldo dompet asal dicek ulang saat disetujui.
 * Perpindahan saldo sendiri dikerjakan DompetService::pindahkan (terkunci, tercatat di buku besar).
 */
class TransferDompetService
{
    public function __construct(private DompetService $dompet)
    {
    }

    /**
     * @throws AuthorizationException   pasangan dompet tidak diizinkan untuk pengguna ini
     * @throws SaldoTidakCukupException saldo dompet asal kurang
     * @throws InvalidArgumentException jumlah/dompet tidak valid
     */
    public function buat(User $user, int $idAsal, int $idTujuan, float|int|string $jumlah, ?string $keterangan = null): TransferDompet
    {
        $jumlah = round((float) $jumlah, 2);
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah harus lebih dari 0.');
        }
        if ($idAsal === $idTujuan) {
            throw new InvalidArgumentException('Dompet asal dan tujuan harus berbeda.');
        }

        $asal   = Dompet::with('toko')->findOrFail($idAsal);
        $tujuan = Dompet::with('toko')->findOrFail($idTujuan);
        $perluPersetujuan = $this->perluPersetujuan($user, $asal, $tujuan);

        // Setoran belum memindahkan uang, tapi tidak masuk akal diajukan bila saldo memang sudah kurang.
        if ($perluPersetujuan && $this->sen($asal->saldo) < $this->sen($jumlah)) {
            throw new SaldoTidakCukupException($asal->nama, (float) $asal->saldo, $jumlah);
        }

        // Nomor transfer dibuat dari hitungan hari ini; bila bentrok dengan transaksi bersamaan
        // (unique index no_transfer), ulangi dengan nomor baru.
        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(fn () => $this->simpan($user, $asal, $tujuan, $jumlah, $keterangan, $perluPersetujuan));
            } catch (QueryException $e) {
                if ($coba >= 5 || $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }
    }

    /**
     * @throws AuthorizationException
     * @throws SaldoTidakCukupException saldo dompet asal sudah tidak cukup; permintaan tetap Menunggu
     * @throws InvalidArgumentException sudah diproses
     */
    public function setujui(int $idTransfer, User $user): TransferDompet
    {
        $this->hanyaSuperadmin($user);

        return DB::transaction(function () use ($idTransfer, $user) {
            $transfer = TransferDompet::whereKey($idTransfer)->lockForUpdate()->firstOrFail();
            $this->pastikanMenunggu($transfer);

            // Dicek ulang di dalam pindahkan(): kurang = melempar exception, status tetap Menunggu.
            $this->dompet->pindahkan($transfer->id_dompet_asal, $transfer->id_dompet_tujuan, $transfer->jumlah,
                $transfer->id_transfer, $user->id_user, $this->keterangan($transfer));

            $transfer->update([
                'status'            => TransferDompet::DISETUJUI,
                'id_user_penyetuju' => $user->id_user,
                'tanggal_proses'    => now(),
            ]);

            return $transfer;
        });
    }

    public function tolak(int $idTransfer, User $user, string $alasan): TransferDompet
    {
        $this->hanyaSuperadmin($user);

        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($idTransfer, $user, $alasan) {
            $transfer = TransferDompet::whereKey($idTransfer)->lockForUpdate()->firstOrFail();
            $this->pastikanMenunggu($transfer);

            $transfer->update([
                'status'            => TransferDompet::DITOLAK,
                'alasan_penolakan'  => Str::limit($alasan, 255, ''),
                'id_user_penyetuju' => $user->id_user,
                'tanggal_proses'    => now(),
            ]);

            return $transfer;
        });
    }

    // ---------------------------------------------------------------- internal

    private function simpan(User $user, Dompet $asal, Dompet $tujuan, float $jumlah,
                            ?string $keterangan, bool $perluPersetujuan): TransferDompet
    {
        $transfer = TransferDompet::create([
            'no_transfer'      => $this->nomorBaru(),
            'tanggal'          => now(),
            'id_dompet_asal'   => $asal->id_dompet,
            'id_dompet_tujuan' => $tujuan->id_dompet,
            'jumlah'           => number_format($jumlah, 2, '.', ''),
            'id_user_pengaju'  => $user->id_user,
            'status'           => $perluPersetujuan ? TransferDompet::MENUNGGU : TransferDompet::DISETUJUI,
            'tanggal_proses'   => $perluPersetujuan ? null : now(),
            'keterangan'       => $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null,
        ]);

        if (! $perluPersetujuan) {
            $this->dompet->pindahkan($asal->id_dompet, $tujuan->id_dompet, $jumlah,
                $transfer->id_transfer, $user->id_user, $this->keterangan($transfer));
        }

        return $transfer;
    }

    /** @return bool true = setoran yang harus disetujui Super Admin */
    private function perluPersetujuan(User $user, Dompet $asal, Dompet $tujuan): bool
    {
        if ($user->isSuperadmin()) {
            return false;
        }

        if (! $user->isAdmin() || ! $user->id_toko) {
            throw new AuthorizationException('Anda tidak berhak memindahkan uang antar dompet.');
        }

        if ((int) $asal->id_toko !== (int) $user->id_toko) {
            throw new AuthorizationException('Anda hanya dapat memindahkan uang dari dompet toko Anda.');
        }

        if ($tujuan->id_toko === null) {
            return true;                                   // setoran ke Super Admin
        }

        if ((int) $tujuan->id_toko === (int) $user->id_toko) {
            return false;                                  // antar dompet toko sendiri
        }

        throw new AuthorizationException('Transfer ke toko lain tidak diizinkan. Gunakan setoran ke Super Admin.');
    }

    private function hanyaSuperadmin(User $user): void
    {
        if (! $user->isSuperadmin()) {
            throw new AuthorizationException('Hanya Super Admin yang dapat memproses setoran.');
        }
    }

    private function pastikanMenunggu(TransferDompet $transfer): void
    {
        if (! $transfer->menunggu()) {
            throw new InvalidArgumentException("Transfer {$transfer->no_transfer} sudah diproses ({$transfer->status_label}).");
        }
    }

    private function nomorBaru(): string
    {
        $urut = TransferDompet::whereDate('tanggal', now()->toDateString())->count() + 1;

        return sprintf('TRF-%s-%03d', now()->format('Ymd'), $urut);
    }

    private function keterangan(TransferDompet $transfer): string
    {
        return Str::limit("Transfer {$transfer->no_transfer}" . ($transfer->keterangan ? " - {$transfer->keterangan}" : ''), 255, '');
    }

    private function sen(float|int|string $jumlah): int
    {
        return (int) round(((float) $jumlah) * 100);
    }
}
