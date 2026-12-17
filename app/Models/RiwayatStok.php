<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStok extends Model
{
    protected $table = 'riwayat_stok';
    protected $primaryKey = 'id_riwayat';
    public $timestamps = false;

    protected $fillable = ['id_produk', 'id_toko', 'jenis', 'jumlah', 'stok_sesudah',
                           'referensi_id', 'tanggal', 'id_user'];

    protected $casts = ['tanggal' => 'datetime'];

    public function produk() { return $this->belongsTo(Produk::class, 'id_produk', 'id_produk'); }
    public function toko()   { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
    public function user()   { return $this->belongsTo(User::class, 'id_user', 'id_user'); }
}
