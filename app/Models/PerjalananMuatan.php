<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerjalananMuatan extends Model
{
    protected $table = 'perjalanan_muatan';
    protected $fillable = ['perjalanan_id', 'barang_id', 'jumlah_pesanan', 'jumlah_cadangan', 'jumlah_sisa'];

    protected function casts(): array
    {
        return [
            'jumlah_pesanan' => 'decimal:2',
            'jumlah_cadangan' => 'decimal:2',
            'jumlah_sisa' => 'decimal:2',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function getJumlahMuatAttribute(): float
    {
        return (float) $this->jumlah_pesanan + (float) $this->jumlah_cadangan;
    }
}
