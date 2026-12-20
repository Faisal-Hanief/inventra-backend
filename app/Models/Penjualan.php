<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penjualan extends Model
{
    protected $table = 'penjualan';
    protected $fillable = [
        'no_penjualan', 'perjalanan_id', 'customer_id', 'tanggal', 'metode_bayar',
        'total', 'catatan', 'dicatat_oleh', 'ai_scan_id',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'total' => 'decimal:2'];
    }

    /** PJ-20261205-001 */
    public static function nomorBaru(string $tanggal): string
    {
        $tgl = str_replace('-', '', $tanggal);
        $urut = self::whereDate('tanggal', $tanggal)->count() + 1;
        return sprintf('PJ-%s-%03d', $tgl, $urut);
    }

    public function perjalanan(): BelongsTo
    {
        return $this->belongsTo(Perjalanan::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PenjualanDetail::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
