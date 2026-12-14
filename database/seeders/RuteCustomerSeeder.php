<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Rute;
use Illuminate\Database\Seeder;

class RuteCustomerSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['A', 'B', 'C'] as $kode) {
            Rute::firstOrCreate(['kode' => $kode], ['nama' => "Rute {$kode}"]);
        }

        // Dua toko dari contoh nota mitra. Toko lain diisi setelah datanya didapat dari Mega Buwana.
        $ruteA = Rute::where('kode', 'A')->value('id');
        Customer::firstOrCreate(['nama_toko' => 'Arno', 'rute_id' => $ruteA], ['daerah' => 'P.U.A', 'urutan' => 1, 'jenis_langganan' => 'pesan_dulu']);
        Customer::firstOrCreate(['nama_toko' => 'Bu Rebar (Ira)', 'rute_id' => $ruteA], ['daerah' => 'Gedung Ram', 'urutan' => 2, 'jenis_langganan' => 'pesan_dulu']);
    }
}
