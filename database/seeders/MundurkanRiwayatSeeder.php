<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mundurkan SELURUH riwayat supaya 5 hari terakhir kosong (data terbaru berhenti di 5 hari lalu),
 * lalu acak jumlah transaksi penjualan per hari.
 *
 * Jalankan:  php artisan db:seed --class=MundurkanRiwayatSeeder
 *
 * Langkah:
 *  1. Semua tanggal riwayat digeser mundur dengan selisih yang sama, sampai data terbaru jatuh di (hari ini - 5).
 *     Dicek dari data terbaru, jadi aman dijalankan ulang: bila sudah mundur, tidak digeser lagi.
 *     Tabel yang ikut: penjualan, pembelian, biaya, gaji, transfer dompet, mutasi stok, riwayat dompet, riwayat stok.
 *  2. Transaksi penjualan disebar ulang secara acak ke hari-hari dalam rentang data
 *     (ada hari ramai dan hari sepi); catatan dompet dan stoknya ikut dipindah.
 *  3. Nomor transaksi/transfer/mutasi dibuat ulang agar tanggal di nomor sesuai dan urutannya rapi.
 *
 * Saldo dompet dan stok tidak berubah. Hanya untuk data percobaan: perubahan tidak bisa dibatalkan.
 */
class MundurkanRiwayatSeeder extends Seeder
{
    /** Banyak hari terakhir yang dikosongkan. */
    private const HARI_KOSONG = 5;

    /** [tabel, kolom] yang menentukan rentang data (tanggal terawal dan terbaru). */
    private const KOLOM_ACUAN = [
        ['penjualan', 'tanggal'], ['pembelian', 'tanggal'],
        ['biaya_operasional', 'tanggal_bayar'], ['penggajian', 'tanggal_bayar'],
        ['transfer_dompet', 'tanggal'], ['transfer_dompet', 'tanggal_proses'],
        ['mutasi_stok', 'tanggal'], ['mutasi_stok', 'tanggal_proses'],
        ['transaksi_dompet', 'tanggal'], ['riwayat_stok', 'tanggal'],
    ];

    /** Kolom DATE (tanpa jam) dan DATETIME yang ikut digeser. */
    private const KOLOM_DATE = [
        ['pembelian', 'tanggal'], ['biaya_operasional', 'tanggal_bayar'], ['penggajian', 'tanggal_bayar'],
    ];
    private const KOLOM_DATETIME = [
        ['penjualan', 'tanggal'], ['penjualan', 'created_at'],
        ['transfer_dompet', 'tanggal'], ['transfer_dompet', 'tanggal_proses'],
        ['mutasi_stok', 'tanggal'], ['mutasi_stok', 'tanggal_proses'],
        ['transaksi_dompet', 'tanggal'], ['riwayat_stok', 'tanggal'],
        ['pembelian', 'created_at'], ['biaya_operasional', 'created_at'], ['penggajian', 'created_at'],
    ];

    public function run(): void
    {
        $awal  = $this->tanggalTerawal();
        $akhir = $this->tanggalTerbaru();
        if (! $awal || ! $akhir) {
            $this->command?->warn('Belum ada riwayat transaksi.');

            return;
        }

        $target = Carbon::now()->startOfDay()->subDays(self::HARI_KOSONG);
        $selisih = max(0, (int) $akhir->diffInDays($target, false) * -1);   // hari yang harus dimundurkan

        DB::transaction(function () use ($selisih, &$awal, &$akhir) {
            if ($selisih > 0) {
                foreach (self::KOLOM_DATE as [$tabel, $kolom]) {
                    DB::table($tabel)->update([$kolom => DB::raw($this->mundur($kolom, $selisih, true))]);
                }
                foreach (self::KOLOM_DATETIME as [$tabel, $kolom]) {
                    DB::table($tabel)->update([$kolom => DB::raw($this->mundur($kolom, $selisih, false))]);
                }
                $awal  = $awal->copy()->subDays($selisih);
                $akhir = $akhir->copy()->subDays($selisih);
            }

            $this->acakPenjualan($awal, $akhir);

            $this->nomorUlangPenjualan();
            $this->nomorUlangHarian('transfer_dompet', 'id_transfer', 'no_transfer', 'TRF');
            $this->nomorUlangHarian('mutasi_stok', 'id_mutasi', 'no_mutasi', 'MTS');
        });

        $per = DB::table('penjualan')->selectRaw('DATE(tanggal) as hari, COUNT(*) as jumlah')->groupBy('hari')->orderBy('hari')->get();
        $this->command?->info(($selisih > 0 ? "Riwayat dimundurkan {$selisih} hari. " : 'Riwayat sudah berada di rentang yang benar. ')
            . "Data terbaru: {$akhir->toDateString()}. Penjualan per hari: "
            . $per->map(fn ($r) => "{$r->hari} ({$r->jumlah})")->implode(', '));
    }

    // ------------------------------------------------------------------ rentang tanggal

    private function tanggalTerawal(): ?Carbon
    {
        $nilai = collect(self::KOLOM_ACUAN)->map(fn ($k) => DB::table($k[0])->min($k[1]))->filter();

        return $nilai->isEmpty() ? null : Carbon::parse($nilai->min())->startOfDay();
    }

    private function tanggalTerbaru(): ?Carbon
    {
        $nilai = collect(self::KOLOM_ACUAN)->map(fn ($k) => DB::table($k[0])->max($k[1]))->filter();

        return $nilai->isEmpty() ? null : Carbon::parse($nilai->max())->startOfDay();
    }

    /** Ekspresi SQL "kolom dimundurkan N hari" (MySQL/MariaDB atau SQLite). */
    private function mundur(string $kolom, int $hari, bool $hanyaTanggal): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return ($hanyaTanggal ? 'date' : 'datetime') . "({$kolom}, '-{$hari} days')";
        }

        return "DATE_SUB({$kolom}, INTERVAL {$hari} DAY)";
    }

    // ------------------------------------------------------------------ acak penjualan

    private function acakPenjualan(Carbon $awal, Carbon $akhir): void
    {
        $semua = DB::table('penjualan')->orderBy('id_penjualan')->pluck('id_penjualan');
        if ($semua->isEmpty()) {
            return;
        }

        $hari  = (int) $awal->diffInDays($akhir);
        $bobot = [];
        for ($i = 0; $i <= $hari; $i++) {
            $bobot[$i] = random_int(1, 10);      // hari ramai dan hari sepi
        }
        $total = array_sum($bobot);

        foreach ($semua as $id) {
            $r = random_int(1, $total);
            $pilih = array_key_last($bobot);
            foreach ($bobot as $i => $b) {
                if (($r -= $b) <= 0) {
                    $pilih = $i;
                    break;
                }
            }

            // Jam 09.00-20.59, setelah pembelian/penyesuaian awal yang dibuat pagi hari.
            $waktu = $awal->copy()->addDays($pilih)->setTime(random_int(9, 20), random_int(0, 59), random_int(0, 59))
                ->format('Y-m-d H:i:s');

            DB::table('penjualan')->where('id_penjualan', $id)->update(['tanggal' => $waktu, 'created_at' => $waktu]);
            DB::table('transaksi_dompet')->where('jenis_transaksi', 'penjualan')->where('referensi_id', $id)->update(['tanggal' => $waktu]);
            DB::table('riwayat_stok')->where('jenis', 'penjualan')->where('referensi_id', $id)->update(['tanggal' => $waktu]);
        }
    }

    // ------------------------------------------------------------------ penomoran ulang

    private function nomorUlangPenjualan(): void
    {
        // Nomor lama dikosongkan dulu agar tidak bentrok dengan unique index saat nomor baru dipasang.
        foreach (DB::table('penjualan')->pluck('id_penjualan') as $id) {
            DB::table('penjualan')->where('id_penjualan', $id)->update(['no_transaksi' => 'TMP-' . $id]);
        }

        $kode = DB::table('toko')->pluck('kode_toko', 'id_toko');
        $baris = DB::table('penjualan')->orderBy('tanggal')->orderBy('id_penjualan')->get(['id_penjualan', 'id_toko', 'tanggal']);

        $urut = [];
        foreach ($baris as $b) {
            $tgl = Carbon::parse($b->tanggal);
            $kunci = $b->id_toko . '|' . $tgl->toDateString();
            $urut[$kunci] = ($urut[$kunci] ?? 0) + 1;

            DB::table('penjualan')->where('id_penjualan', $b->id_penjualan)->update([
                'no_transaksi' => sprintf('TRX-%s-%s-%03d', $kode[$b->id_toko], $tgl->format('Ymd'), $urut[$kunci]),
            ]);
        }
    }

    private function nomorUlangHarian(string $tabel, string $pk, string $kolomNomor, string $awalan): void
    {
        foreach (DB::table($tabel)->pluck($pk) as $id) {
            DB::table($tabel)->where($pk, $id)->update([$kolomNomor => 'TMP-' . $id]);
        }

        $urut = [];
        foreach (DB::table($tabel)->orderBy('tanggal')->orderBy($pk)->get([$pk, 'tanggal']) as $b) {
            $tgl = Carbon::parse($b->tanggal);
            $urut[$tgl->toDateString()] = ($urut[$tgl->toDateString()] ?? 0) + 1;

            DB::table($tabel)->where($pk, $b->{$pk})->update([
                $kolomNomor => sprintf('%s-%s-%03d', $awalan, $tgl->format('Ymd'), $urut[$tgl->toDateString()]),
            ]);
        }
    }
}
