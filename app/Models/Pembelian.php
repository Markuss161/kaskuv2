<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembelian extends Model
{
    protected $table = 'pembelian';
    protected $primaryKey = 'id_pembelian';
        protected $fillable = ['no_faktur', 'tanggal', 'id_toko', 'id_supplier', 'id_user', 'id_dompet', 'total'];
    protected $casts = ['tanggal' => 'date'];

    public function toko()     { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
    public function supplier() { return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier'); }
    public function dompet()   { return $this->belongsTo(Dompet::class, 'id_dompet', 'id_dompet'); }
    public function user()     { return $this->belongsTo(User::class, 'id_user', 'id_user'); }
    public function detail()   { return $this->hasMany(DetailPembelian::class, 'id_pembelian', 'id_pembelian'); }
}
