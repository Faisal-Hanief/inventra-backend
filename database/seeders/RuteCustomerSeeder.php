<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Rute;
use Illuminate\Database\Seeder;

/**
 * Daftar toko langganan per rute dari Mega Buwana (dikirim mitra, 21 Des 2026).
 * Urutan di daftar = urutan kunjungan (perlu dikonfirmasi kepada mitra).
 * Jenis langganan belum diketahui, sementara "tidak_pesan" (perlu dikonfirmasi).
 * Koordinat lokasi diisi nanti lewat peta (web / aplikasi).
 */
class RuteCustomerSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'A' => [
                ['Hi. Mundiri', 'Mulyo Asri'],
                ['Ibu Mus', 'Mulyo Asri'],
                ['Tunas Nauli', 'Daya Murni'],
                ['Sumber Nauli', 'Daya Murni'],
                ['Prima Yoga', 'Daya Murni'],
                ['Lambaian', 'Kota Bumi'],
                ['Nur', 'Kota Bumi'],
                ['Mukhtar', 'Kota Bumi'],
                ['Anton', 'Bukit'],
                ['Armizal', 'Bukit'],
                ['Hi. Aceng', 'Bukit'],
                ['Boya', 'Way Tebu'],
                ['Hi. Noval', 'Way Tebu'],
                ['Wahid', 'Giham'],
                ['Hi. Tarhim', 'Giham'],
                // Dari contoh nota mitra sebelumnya; rutenya perlu dikonfirmasi
                ['Arno', 'P.U.A', 'pesan_dulu'],
                ['Bu Rebar (Ira)', 'Gedung Ram', 'pesan_dulu'],
            ],
            'B' => [
                ['Agus', 'Brabasan'],
                ['Surya Logam', 'Brabasan'],
                ['Alip', 'Pidada'],
                ['Setioko', 'Pidada'],
                ['Sulaiman', 'Gedong Aji'],
                ['Ucok', 'Gedong Aji'],
                ['Helmi', 'Unit 2'],
                ['Untung', 'Unit 2'],
                ['Pak Sis', 'Rawa Jitu'],
                ['Slamet', 'Rawa Jitu'],
            ],
            'C' => [
                ['Simpang Jaya', 'Pal Putih'],
                ['Iwang', 'Pal Putih'],
                ['Mulya Tani', 'Srimino Sari'],
                ['Tanggerang 2', 'Srigading'],
                ['Epi', 'Penet'],
                ['Hi. Agus', 'Penet'],
                ['Ii / Samsu', 'Labuan Maringei'],
                ['Mustholeh', 'Labuan'],
                ['Kae', 'Pasir Sakti'],
                ['SKM', 'Pasir Sakti'],
                ['Rudi Wijaya', 'Pematang Pasir'],
                ['Bagja', 'Labuan Ratu'],
                ['Dika', 'Labuan Ratu'],
            ],
        ];

        foreach ($data as $kode => $toko) {
            $rute = Rute::firstOrCreate(['kode' => $kode], ['nama' => "Rute {$kode}"]);
            foreach ($toko as $i => $t) {
                Customer::updateOrCreate(
                    ['rute_id' => $rute->id, 'nama_toko' => $t[0]],
                    ['daerah' => $t[1], 'urutan' => $i + 1, 'jenis_langganan' => $t[2] ?? 'tidak_pesan', 'is_active' => true],
                );
            }
        }
    }
}
