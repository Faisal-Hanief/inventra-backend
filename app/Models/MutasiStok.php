<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';
    protected $fillable = [
        'barang_id', 'jenis', 'jumlah', 'stok_sebelum', 'stok_sesudah',
        'referensi_type', 'referensi_id', 'user_id', 'keterangan',
    ];

    protected function casts(): array
    {
        return ['jumlah' => 'decimal:2', 'stok_sebelum' => 'decimal:2', 'stok_sesudah' => 'decimal:2'];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referensi(): MorphTo
    {
        return $this->morphTo();
    }
}
