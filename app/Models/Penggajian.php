<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penggajian extends Model
{
    protected $table = 'penggajian';
    protected $primaryKey = 'id_gaji';

    protected $fillable = ['id_pegawai', 'id_toko', 'periode_bulan', 'periode_tahun', 'gaji_pokok',
                           'tunjangan', 'bonus', 'potongan', 'total_gaji', 'tanggal_bayar',
                           'id_user', 'id_dompet'];

    protected $casts = [
        'tanggal_bayar' => 'date',
        'gaji_pokok'    => 'decimal:2',
        'tunjangan'     => 'decimal:2',
        'bonus'         => 'decimal:2',
        'potongan'      => 'decimal:2',
        'total_gaji'    => 'decimal:2',
    ];

    public function pegawai() { return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai'); }
    public function toko()    { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
    public function dompet()  { return $this->belongsTo(Dompet::class, 'id_dompet', 'id_dompet'); }
    public function user()    { return $this->belongsTo(User::class, 'id_user', 'id_user'); }

    public function getNamaBulanAttribute(): string
    {
        return BiayaOperasional::BULAN[(int) $this->periode_bulan] ?? (string) $this->periode_bulan;
    }
}
