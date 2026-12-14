<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';
    protected $fillable = [
        'no_dokumen', 'distributor_id', 'tanggal_terima', 'asal_pengiriman', 'nama_ekspedisi',
        'no_tanda_terima', 'nama_pengantar', 'no_kendaraan', 'jumlah_coli', 'ongkos_ekspedisi',
        'diterima_oleh', 'ada_selisih', 'catatan', 'ai_scan_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terima' => 'date',
            'ongkos_ekspedisi' => 'decimal:2',
            'ada_selisih' => 'boolean',
        ];
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(BarangMasukDetail::class);
    }

    public function foto(): HasMany
    {
        return $this->hasMany(BarangMasukFoto::class);
    }
}
