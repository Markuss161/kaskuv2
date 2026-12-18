<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriBiaya extends Model
{
    public const SEWA = 'Sewa Tempat';

    protected $table = 'kategori_biaya';
    protected $primaryKey = 'id_kategori_biaya';
    public $timestamps = false;
    protected $fillable = ['nama_kategori_biaya'];

    public function biaya() { return $this->hasMany(BiayaOperasional::class, 'id_kategori_biaya', 'id_kategori_biaya'); }

    public function isSewa(): bool
    {
        return $this->nama_kategori_biaya === self::SEWA;
    }
}
