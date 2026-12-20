<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Toko extends Model
{
    protected $table = 'toko';
    protected $primaryKey = 'id_toko';
    protected $fillable = ['kode_toko', 'nama_toko', 'alamat', 'telepon', 'status'];

    protected static function booted(): void
        {
        // Setiap toko baru otomatis punya dompet tunai & non-tunai.
    static::created(fn (Toko $toko) => Dompet::buatUntukToko($toko->id_toko));
        }

    public function dompet() { return $this->hasMany(Dompet::class, 'id_toko', 'id_toko'); }
    public function users() { return $this->hasMany(User::class, 'id_toko', 'id_toko'); }
    public function stok()  { return $this->hasMany(StokToko::class, 'id_toko', 'id_toko'); }
}
