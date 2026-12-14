<?php

namespace Database\Seeders;

use App\Models\Distributor;
use Illuminate\Database\Seeder;

class DistributorSeeder extends Seeder
{
    public function run(): void
    {
        // Dari contoh surat jalan / nota yang dikirim mitra
        Distributor::firstOrCreate(['nama' => 'CV Adika Makmur Prakasa'], ['kota' => 'Jakarta']);
        Distributor::firstOrCreate(['nama' => 'CV Mega Anugerah Plastik'], ['kota' => 'Bandar Lampung']);
    }
}
