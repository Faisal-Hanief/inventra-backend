<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenjualanDetail extends Model
{
    protected $table = 'penjualan_detail';
    protected $fillable = ['penjualan_id', 'barang_id', 'jumlah', 'berat_kg', 'rincian_berat', 'harga_satuan', 'subtotal', 'sudah_dicek'];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'berat_kg' => 'decimal:2',
            'rincian_berat' => 'array',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'sudah_dicek' => 'boolean',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }
}
