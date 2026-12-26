<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    protected $table = 'satuan';
    protected $fillable = ['nama'];

    /** Satuan yang boleh berisi angka desimal (barang ditimbang). Satuan lain wajib bilangan bulat. */
    public const SATUAN_DESIMAL = ['kg'];

    public function bolehDesimal(): bool
    {
        return in_array(strtolower(trim($this->nama)), self::SATUAN_DESIMAL, true);
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class);
    }
}
