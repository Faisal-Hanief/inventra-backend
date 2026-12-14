<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun awal untuk pengembangan. GANTI kata sandi sebelum dipakai mitra.
        User::updateOrCreate(['username' => 'pemilik'], [
            'name' => 'Pemilik',
            'password' => 'password123',
            'role' => User::PEMILIK,
        ]);

        User::updateOrCreate(['username' => 'gudang'], [
            'name' => 'Petugas Gudang',
            'password' => 'password123',
            'role' => User::PETUGAS_GUDANG,
        ]);
    }
}
