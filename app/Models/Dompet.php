<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Saldo hanya boleh diubah lewat App\Services\DompetService
 * (supaya selalu terkunci, tercatat di transaksi_dompet, dan tidak pernah negatif).
 */
class Dompet extends Model
{
    public const TUNAI    = 'tunai';
    public const NONTUNAI = 'nontunai';
    public const JENIS    = [self::TUNAI, self::NONTUNAI];
    public const LABEL    = [self::TUNAI => 'Tunai', self::NONTUNAI => 'Non-tunai'];

    protected $table = 'dompet';
    protected $primaryKey = 'id_dompet';
    protected $fillable = ['id_toko', 'jenis'];     // saldo sengaja tidak fillable
    protected $casts = ['saldo' => 'decimal:2'];

    public function toko()      { return $this->belongsTo(Toko::class, 'id_toko', 'id_toko'); }
    public function transaksi() { return $this->hasMany(TransaksiDompet::class, 'id_dompet', 'id_dompet'); }

    public function getLabelAttribute(): string
    {
        return self::LABEL[$this->jenis] ?? $this->jenis;
    }

    /** Contoh: "Tunai - Minimarket Pusat" atau "Tunai - Super Admin". */
    public function getNamaAttribute(): string
    {
        return $this->label . ' - ' . ($this->id_toko ? ($this->toko?->nama_toko ?? "Toko #{$this->id_toko}") : 'Super Admin');
    }

    public function scopeMilikToko($q, int $idToko)
    {
        return $q->where('id_toko', $idToko);
    }

    public function scopeMilikSuperadmin($q)
    {
        return $q->whereNull('id_toko');
    }

    /** Buat dompet tunai & non-tunai untuk toko (aman dipanggil berulang). */
    public static function buatUntukToko(int $idToko): void
    {
        foreach (self::JENIS as $jenis) {
            self::firstOrCreate(['id_toko' => $idToko, 'jenis' => $jenis]);
        }
    }

    /** Pastikan dua dompet Super Admin ada (aman dipanggil berulang). */
    public static function pastikanSuperadmin(): void
    {
        foreach (self::JENIS as $jenis) {
            if (! self::whereNull('id_toko')->where('jenis', $jenis)->exists()) {
                self::create(['id_toko' => null, 'jenis' => $jenis]);
            }
        }
    }
}
