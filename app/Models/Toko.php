<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Toko extends Model
{
    protected $table = 'toko';
    protected $primaryKey = 'id_toko';
    protected $fillable = ['kode_toko', 'nama_toko', 'alamat', 'telepon', 'status'];

    public function users() { return $this->hasMany(User::class, 'id_toko', 'id_toko'); }
    public function stok()  { return $this->hasMany(StokToko::class, 'id_toko', 'id_toko'); }
}
