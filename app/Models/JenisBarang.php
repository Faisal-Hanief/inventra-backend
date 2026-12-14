<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisBarang extends Model
{
    protected $table = 'jenis_barang';
    protected $fillable = ['nama', 'kode_prefix'];

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class);
    }
}
