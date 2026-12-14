<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    protected $table = 'customer';
    protected $fillable = [
        'rute_id', 'nama_toko', 'daerah', 'no_telp', 'alamat',
        'latitude', 'longitude', 'urutan', 'jenis_langganan', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function rute(): BelongsTo
    {
        return $this->belongsTo(Rute::class);
    }
}
