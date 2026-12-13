<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailPembelian extends Model
{
    protected $table = 'detail_pembelian';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;
    protected $fillable = ['id_pembelian', 'id_produk', 'harga_beli', 'jumlah', 'subtotal'];

    public function pembelian() { return $this->belongsTo(Pembelian::class, 'id_pembelian', 'id_pembelian'); }
    public function produk()    { return $this->belongsTo(Produk::class, 'id_produk', 'id_produk'); }
}
