<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Distributor extends Model
{
    protected $table = 'distributor';
    protected $fillable = ['nama', 'kota', 'no_telp', 'alamat', 'is_active', 'created_by'];
    protected $casts = ['is_active' => 'boolean'];

    public function barangMasuk(): HasMany
    {
        return $this->hasMany(BarangMasuk::class);
    }

    public function alias(): HasMany
    {
        return $this->hasMany(BarangAlias::class);
    }
}
