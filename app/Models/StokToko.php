<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StokToko extends Model
{
    protected $table = 'stok_toko';
    protected $primaryKey = null;      // kunci gabungan (id_produk, id_toko)
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['id_produk', 'id_toko', 'stok', 'stok_minimum'];

    public function produk() { return $this->belongsTo(Produk::class, 'id_produk', 'id_produk'); }
    public function toko()   { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
}
