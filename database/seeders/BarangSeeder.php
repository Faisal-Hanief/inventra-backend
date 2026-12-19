<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\MutasiStok;
use App\Models\Satuan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data barang dari file "Data Barang INVENTRA.xlsx" (diisi tim dari informasi mitra).
 * Kolom stok dan stok_minimum = DATA SIMULASI untuk pengujian, bukan data asli mitra.
 */
class BarangSeeder extends Seeder
{
    public function run(): void
    {
        // [kode, jenis, ukuran, merek, satuan, harga saran, stok minimum, stok awal, harga per kg?]
        // Barang bertanda true: stok dalam bal, harga saran = harga per kg (dijual per bal, ditimbang).
        $data = [
            ['TRP-2X3', 'Terpal', '2x3', 'Singamas/Sakura', 'pcs', 42000, 20, 130],
            ['TRP-3X4', 'Terpal', '3x4', 'Singamas/Sakura', 'pcs', 84000, 20, 140],
            ['TRP-4X6', 'Terpal', '4x6', 'Singamas/Sakura', 'pcs', 168000, 20, 100],
            ['TRP-5X7', 'Terpal', '5x7', 'Singamas/Sakura', 'pcs', 245000, 20, 120],
            ['TRP-6X8', 'Terpal', '6x8', 'Singamas/Sakura', 'pcs', 336000, 20, 90],
            ['TMB-1MM', 'Tambang', '1 mm', 'Indostar', 'roll', 20000, 10, 35],
            ['TMB-1.5MM', 'Tambang', '1.5 mm', 'Indostar', 'roll', 20000, 10, 70],
            ['TMB-2MM', 'Tambang', '2 mm', 'Indostar', 'roll', 20000, 10, 75],
            ['TMB-2.5MM', 'Tambang', '2.5 mm', 'Indostar', 'roll', 20000, 10, 30],
            ['TMB-3MM', 'Tambang', '3 mm', null, 'bal', 48000, 5, 20, true],
            ['TMB-4MM', 'Tambang', '4 mm', null, 'bal', 48000, 5, 25, true],
            ['TMB-5MM', 'Tambang', '5 mm', null, 'bal', 48000, 5, 30, true],
            ['TMB-6MM', 'Tambang', '6 mm', null, 'bal', 48000, 5, 35, true],
            ['TMB-7MM', 'Tambang', '7 mm', null, 'bal', 48000, 5, 40, true],
            ['TMB-8MM', 'Tambang', '8 mm', null, 'bal', 48000, 5, 25, true],
            ['PEH-1.5M', 'PE Hitam', '1.5 m', 'Sawo', 'bal', 25000, 5, 20, true],
            ['PEH-2M', 'PE Hitam', '2 m', 'Sawo', 'bal', 25000, 5, 30, true],
            ['PEB-1M', 'PE Biru', '1 m', 'Mawar', 'bal', 28000, 5, 25, true],
            ['WRG-100M', 'Waring', '100 m', 'Jangkar', 'roll', 270000, 10, 30],
            ['WRG-50M', 'Waring', '50 m', 'Jangkar', 'roll', 135000, 10, 80],
            ['TKL-KUNING', 'Tali Kelam', 'Kuning', null, 'bal', 180000, 10, 40],
            ['KSH-TUA', 'Kasa Hijau', 'Tua', null, 'roll', 340000, 10, 45],
            ['KSH-MUDA', 'Kasa Hijau', 'Muda', null, 'roll', 380000, 10, 35],
            ['TRR-2X100M', 'Terpal Roll', '2 x 100 m', 'Swallow', 'roll', 1200000, 10, 55],
            ['PRN-3X100M-75', 'Paranet', '3 x 100 m (75%)', 'Maxima', 'roll', 1000000, 10, 80],
            ['KRP-15M', 'Karpet Lantai', '15 m', 'Empire', 'roll', 135000, 10, 60],
            ['KRP-20M', 'Karpet Lantai', '20 m', 'Pataya', 'roll', 250000, 10, 65],
            ['RDG-STD', 'Roda Gerobak', 'Standar', null, 'set', 310000, 10, 50],
            ['KRG-75X115', 'Karung', '75 x 115', null, 'bal', 1200000, 10, 70],
            ['PKU-2IN', 'Paku', '2 in', null, 'dus', 300000, 10, 45],
            ['PKU-4IN', 'Paku', '4 in', null, 'dus', 300000, 10, 50],
            ['PLB-20X20', 'Polibag', '20x20', null, 'bal', 22500, 5, 30, true],
            ['PLB-30X30', 'Polibag', '30x30', null, 'bal', 22500, 5, 20, true],
        ];

        $jenis = JenisBarang::pluck('id', 'nama');
        $satuan = Satuan::pluck('id', 'nama');
        $pemilik = User::where('username', 'pemilik')->value('id');

        foreach ($data as $baris) {
            [$kode, $j, $ukuran, $merek, $sat, $harga, $min, $stok] = $baris;
            $perKg = $baris[8] ?? false;
            $barang = Barang::updateOrCreate(['kode_barang' => $kode], [
                'jenis_barang_id' => $jenis[$j],
                'satuan_id' => $satuan[$sat],
                'ukuran' => $ukuran,
                'merek' => $merek,
                'harga_jual' => $harga,
                'harga_per_kg' => $perKg,
                'stok_minimum' => $min,
                'stok' => $stok,
            ]);

            // Stok awal juga dicatat di riwayat supaya kartu stok konsisten
            MutasiStok::firstOrCreate(
                ['barang_id' => $barang->id, 'jenis' => 'penyesuaian', 'keterangan' => 'Stok awal (data simulasi)'],
                ['jumlah' => $stok, 'stok_sebelum' => 0, 'stok_sesudah' => $stok, 'user_id' => $pemilik]
            );
        }
    }
}
