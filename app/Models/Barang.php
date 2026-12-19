<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Barang extends Model
{
    protected $table = 'barang';

    protected $fillable = [
        'jenis_barang_id', 'satuan_id', 'ukuran', 'merek', 'kode_barang',
        'harga_jual', 'harga_per_kg', 'stok', 'stok_minimum', 'is_active',
    ];

    protected $appends = ['nama', 'status_stok'];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
            'stok' => 'decimal:2',
            'stok_minimum' => 'decimal:2',
            'harga_per_kg' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Barang $barang) {
            if (empty($barang->kode_barang)) {
                $barang->kode_barang = self::generateKode($barang);
            }
        });
    }

    /** TRP + "2 x 3" -> TRP-2X3; jika sudah dipakai -> TRP-2X3-2 */
    public static function generateKode(Barang $barang): string
    {
        $prefix = JenisBarang::findOrFail($barang->jenis_barang_id)->kode_prefix;
        $ukuran = Str::upper(preg_replace('/[^A-Za-z0-9.]/', '', $barang->ukuran));
        $base = "{$prefix}-{$ukuran}";
        $kode = $base;
        $i = 2;
        while (self::where('kode_barang', $kode)->exists()) {
            $kode = "{$base}-{$i}";
            $i++;
        }
        return $kode;
    }

    public function jenisBarang(): BelongsTo
    {
        return $this->belongsTo(JenisBarang::class);
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class);
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiStok::class)->latest();
    }

    /** Contoh: "Terpal 2x3" */
    public function getNamaAttribute(): string
    {
        return trim(($this->jenisBarang?->nama ?? '') . ' ' . $this->ukuran);
    }

    /** aman | menipis | habis */
    public function getStatusStokAttribute(): string
    {
        $stok = (float) $this->stok;
        if ($stok <= 0) {
            return 'habis';
        }
        return $stok <= (float) $this->stok_minimum ? 'menipis' : 'aman';
    }

    public function scopePerluPerhatian(Builder $q): Builder
    {
        return $q->whereColumn('stok', '<=', 'stok_minimum');
    }
}
