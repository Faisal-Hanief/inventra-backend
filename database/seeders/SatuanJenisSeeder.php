<?php

namespace Database\Seeders;

use App\Models\JenisBarang;
use App\Models\Satuan;
use Illuminate\Database\Seeder;

class SatuanJenisSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['pcs', 'roll', 'bal', 'kg', 'dus', 'set'] as $nama) {
            Satuan::firstOrCreate(['nama' => $nama]);
        }

        $jenis = [
            'Terpal' => 'TRP', 'Terpal Roll' => 'TRR', 'Tambang' => 'TMB',
            'PE Hitam' => 'PEH', 'PE Biru' => 'PEB', 'Waring' => 'WRG',
            'Tali Kelam' => 'TKL', 'Kasa Hijau' => 'KSH', 'Paranet' => 'PRN',
            'Karpet Lantai' => 'KRP', 'Roda Gerobak' => 'RDG', 'Karung' => 'KRG',
            'Paku' => 'PKU', 'Polibag' => 'PLB',
        ];
        foreach ($jenis as $nama => $prefix) {
            JenisBarang::firstOrCreate(['nama' => $nama], ['kode_prefix' => $prefix]);
        }
    }
}
