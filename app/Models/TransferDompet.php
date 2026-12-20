<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferDompet extends Model
{
    public const MENUNGGU  = 'menunggu';
    public const DISETUJUI = 'disetujui';
    public const DITOLAK   = 'ditolak';

    public const STATUS = [
        self::MENUNGGU  => 'Menunggu',
        self::DISETUJUI => 'Disetujui',
        self::DITOLAK   => 'Ditolak',
    ];

    protected $table = 'transfer_dompet';
    protected $primaryKey = 'id_transfer';

    protected $fillable = [
        'no_transfer', 'tanggal', 'id_dompet_asal', 'id_dompet_tujuan', 'jumlah',
        'id_user_pengaju', 'status', 'id_user_penyetuju', 'tanggal_proses',
        'keterangan', 'alasan_penolakan',
    ];

    protected $casts = [
        'tanggal'        => 'datetime',
        'tanggal_proses' => 'datetime',
        'jumlah'         => 'decimal:2',
    ];

    public function dompetAsal()   { return $this->belongsTo(Dompet::class, 'id_dompet_asal', 'id_dompet'); }
    public function dompetTujuan() { return $this->belongsTo(Dompet::class, 'id_dompet_tujuan', 'id_dompet'); }
    public function pengaju()      { return $this->belongsTo(User::class, 'id_user_pengaju', 'id_user'); }
    public function penyetuju()    { return $this->belongsTo(User::class, 'id_user_penyetuju', 'id_user'); }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function menunggu(): bool
    {
        return $this->status === self::MENUNGGU;
    }

    /** Transfer yang dompet asal atau tujuannya milik toko tersebut. */
    public function scopeMelibatkanToko($q, int $idToko)
    {
        return $q->where(fn ($w) => $w
            ->whereHas('dompetAsal', fn ($d) => $d->where('id_toko', $idToko))
            ->orWhereHas('dompetTujuan', fn ($d) => $d->where('id_toko', $idToko)));
    }
}
