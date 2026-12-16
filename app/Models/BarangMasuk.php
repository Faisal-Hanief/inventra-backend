<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';
    protected $fillable = [
        'no_masuk', 'no_dokumen', 'distributor_id', 'tanggal_terima', 'asal_pengiriman', 'nama_ekspedisi',
        'no_tanda_terima', 'nama_pengantar', 'no_kendaraan', 'jumlah_coli', 'ongkos_ekspedisi',
        'diterima_oleh', 'nama_penerima', 'ada_selisih', 'catatan', 'ai_scan_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terima' => 'date',
            'ongkos_ekspedisi' => 'decimal:2',
            'ada_selisih' => 'boolean',
        ];
    }

    /** BM-20261216-001 (urut per tanggal terima) */
    public static function nomorBaru(string $tanggal): string
    {
        $tgl = str_replace('-', '', substr($tanggal, 0, 10));
        $akhir = self::where('no_masuk', 'like', "BM-{$tgl}-%")->orderByDesc('no_masuk')->value('no_masuk');
        $urut = $akhir ? ((int) substr($akhir, -3)) + 1 : 1;
        return sprintf('BM-%s-%03d', $tgl, $urut);
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(BarangMasukDetail::class);
    }

    public function foto(): HasMany
    {
        return $this->hasMany(BarangMasukFoto::class);
    }
}
