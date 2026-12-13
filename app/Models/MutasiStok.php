<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';
    protected $primaryKey = 'id_mutasi';
    public $timestamps = false;
    protected $fillable = ['id_produk', 'id_toko', 'jenis', 'jumlah', 'referensi_id', 'tanggal', 'id_user'];
    protected $casts = ['tanggal' => 'datetime'];

    public function produk() { return $this->belongsTo(Produk::class, 'id_produk', 'id_produk'); }
    public function toko()   { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
    public function user()   { return $this->belongsTo(User::class, 'id_user', 'id_user'); }
}
