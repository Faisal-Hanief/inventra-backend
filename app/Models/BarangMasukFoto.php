<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangMasukFoto extends Model
{
    protected $table = 'barang_masuk_foto';
    protected $fillable = ['barang_masuk_id', 'path', 'jenis', 'keterangan'];
}
