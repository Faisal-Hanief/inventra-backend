<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perjalanan extends Model
{
    public const PERSIAPAN = 'persiapan';
    public const BERJALAN = 'berjalan';
    public const SELESAI = 'selesai';

    protected $table = 'perjalanan';
    protected $fillable = [
        'rute_id', 'status', 'tanggal_rencana', 'tanggal_berangkat',
        'tanggal_kembali', 'keterangan_selisih', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_rencana' => 'date',
            'tanggal_berangkat' => 'datetime',
            'tanggal_kembali' => 'datetime',
        ];
    }

    public function rute(): BelongsTo
    {
        return $this->belongsTo(Rute::class);
    }

    public function muatan(): HasMany
    {
        return $this->hasMany(PerjalananMuatan::class);
    }

    public function penjualan(): HasMany
    {
        return $this->hasMany(Penjualan::class);
    }
}
