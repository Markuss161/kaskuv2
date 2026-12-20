<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'pegawai';
    protected $primaryKey = 'id_pegawai';

    protected $fillable = ['id_toko', 'nama', 'jabatan', 'no_hp', 'gaji_pokok', 'status'];

    protected $casts = ['gaji_pokok' => 'decimal:2'];

    public function toko()       { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
    public function penggajian() { return $this->hasMany(Penggajian::class, 'id_pegawai', 'id_pegawai'); }

    public function scopeAktif($q)
    {
        return $q->where('status', 'aktif');
    }

    public function aktif(): bool
    {
        return $this->status === 'aktif';
    }
}
