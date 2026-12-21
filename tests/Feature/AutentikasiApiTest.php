<?php

namespace Tests\Feature;

use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengujian autentikasi REST API (Sanctum) dan hak akses peran. */
class AutentikasiApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_login_berhasil_mengembalikan_token(): void
    {
        $this->postJson('/api/v1/login', ['username' => 'pemilik', 'password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['status', 'message', 'data' => ['token', 'user' => ['id', 'name', 'role']]]);
    }

    public function test_login_password_salah_ditolak_401(): void
    {
        $this->postJson('/api/v1/login', ['username' => 'pemilik', 'password' => 'salah123'])
            ->assertStatus(401)
            ->assertJsonPath('status', 'error');
    }

    public function test_login_tanpa_isian_ditolak_422(): void
    {
        $this->postJson('/api/v1/login', [])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['errors' => ['username', 'password']]);
    }

    public function test_endpoint_terproteksi_tanpa_token_ditolak_401(): void
    {
        $this->getJson('/api/v1/barang')->assertStatus(401)->assertJsonPath('status', 'error');
    }

    public function test_petugas_gudang_tidak_boleh_penyesuaian_stok_403(): void
    {
        $token = $this->postJson('/api/v1/login', ['username' => 'gudang', 'password' => 'password123'])
            ->json('data.token');

        $this->withToken($token)
            ->postJson('/api/v1/penyesuaian-stok', ['barang_id' => 1, 'stok_fisik' => 5, 'alasan' => 'uji coba'])
            ->assertStatus(403)
            ->assertJsonPath('status', 'error');
    }
}
