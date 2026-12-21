<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailMutasiStok extends Model
{
    protected $table = 'detail_mutasi_stok';
    protected $primaryKey = 'id_detail';
    public $timestamps = false;

    protected $fillable = ['id_mutasi', 'id_produk', 'jumlah'];

    public function mutasi() { return $this->belongsTo(MutasiStok::class, 'id_mutasi', 'id_mutasi'); }
    public function produk() { return $this->belongsTo(Produk::class, 'id_produk', 'id_produk'); }
}
