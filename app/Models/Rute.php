<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rute extends Model
{
    protected $table = 'rute';
    protected $fillable = ['kode', 'nama', 'keterangan'];

    public function customer(): HasMany
    {
        return $this->hasMany(Customer::class)->orderBy('urutan');
    }

    public function perjalanan(): HasMany
    {
        return $this->hasMany(Perjalanan::class);
    }
}
