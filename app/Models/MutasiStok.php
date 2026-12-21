<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    public const MENUNGGU  = 'menunggu';
    public const DISETUJUI = 'disetujui';
    public const DITOLAK   = 'ditolak';

    public const STATUS = [
        self::MENUNGGU  => 'Menunggu',
        self::DISETUJUI => 'Disetujui',
        self::DITOLAK   => 'Ditolak',
    ];

    protected $table = 'mutasi_stok';
    protected $primaryKey = 'id_mutasi';

    protected $fillable = [
        'no_mutasi', 'tanggal', 'id_toko_asal', 'id_toko_tujuan', 'id_user_pengaju',
        'status', 'id_user_penyetuju', 'tanggal_proses', 'keterangan', 'alasan_penolakan',
    ];

    protected $casts = [
        'tanggal'        => 'datetime',
        'tanggal_proses' => 'datetime',
    ];

    public function tokoAsal()   { return $this->belongsTo(Toko::class, 'id_toko_asal', 'id_toko'); }
    public function tokoTujuan() { return $this->belongsTo(Toko::class, 'id_toko_tujuan', 'id_toko'); }
    public function pengaju()    { return $this->belongsTo(User::class, 'id_user_pengaju', 'id_user'); }
    public function penyetuju()  { return $this->belongsTo(User::class, 'id_user_penyetuju', 'id_user'); }
    public function detail()     { return $this->hasMany(DetailMutasiStok::class, 'id_mutasi', 'id_mutasi'); }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function menunggu(): bool
    {
        return $this->status === self::MENUNGGU;
    }

    /** Mutasi yang toko asal atau tujuannya adalah toko tersebut. */
    public function scopeMelibatkanToko($q, int $idToko)
    {
        return $q->where(fn ($w) => $w->where('id_toko_asal', $idToko)->orWhere('id_toko_tujuan', $idToko));
    }
}
