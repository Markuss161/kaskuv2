<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiDompet extends Model
{
    public const LABEL = [
        'penjualan'       => 'Penjualan',
        'pembelian'       => 'Pembelian',
        'biaya'           => 'Biaya operasional',
        'gaji'            => 'Gaji',
        'transfer_masuk'  => 'Transfer masuk',
        'transfer_keluar' => 'Transfer keluar',
        'penyesuaian'     => 'Penyesuaian saldo',
        'pembatalan'      => 'Pembatalan',
    ];

    protected $table = 'transaksi_dompet';
    protected $primaryKey = 'id_transaksi';
    public $timestamps = false;

    protected $fillable = ['id_dompet', 'jenis_transaksi', 'jumlah', 'saldo_sesudah',
                           'referensi_id', 'tanggal', 'keterangan', 'id_user'];

    protected $casts = ['tanggal' => 'datetime', 'jumlah' => 'decimal:2', 'saldo_sesudah' => 'decimal:2'];

    public function dompet() { return $this->belongsTo(Dompet::class, 'id_dompet', 'id_dompet'); }
    public function user()   { return $this->belongsTo(User::class, 'id_user', 'id_user'); }

    public function getLabelAttribute(): string
    {
        return self::LABEL[$this->jenis_transaksi] ?? $this->jenis_transaksi;
    }
}
