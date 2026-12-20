<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangMasukDetail extends Model
{
    protected $table = 'barang_masuk_detail';
    protected $fillable = [
        'barang_masuk_id', 'barang_id', 'jumlah_dokumen', 'jumlah_diterima', 'berat_kg',
        'selisih', 'jumlah_kemasan', 'satuan_kemasan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_dokumen' => 'decimal:2',
            'jumlah_diterima' => 'decimal:2',
            'selisih' => 'decimal:2',
            'jumlah_kemasan' => 'decimal:2',
            'berat_kg' => 'decimal:2',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function barangMasuk(): BelongsTo
    {
        return $this->belongsTo(BarangMasuk::class);
    }
}
