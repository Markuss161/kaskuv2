<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiayaOperasional extends Model
{
    public const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    protected $table = 'biaya_operasional';
    protected $primaryKey = 'id_biaya';

    protected $fillable = ['id_toko', 'id_kategori_biaya', 'periode_bulan', 'periode_tahun', 'jumlah',
                            'tanggal_bayar', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'id_user', 'id_dompet'];

    protected $casts = [
        'tanggal_bayar'   => 'date',
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function toko()     { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
    public function kategori() { return $this->belongsTo(KategoriBiaya::class, 'id_kategori_biaya', 'id_kategori_biaya'); }
    public function dompet()   { return $this->belongsTo(Dompet::class, 'id_dompet', 'id_dompet'); }
    public function user()     { return $this->belongsTo(User::class, 'id_user', 'id_user'); }
}
