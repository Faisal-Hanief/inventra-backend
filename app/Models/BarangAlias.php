<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangAlias extends Model
{
    protected $table = 'barang_alias';
    protected $fillable = ['distributor_id', 'nama_di_dokumen', 'barang_id'];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }
}
