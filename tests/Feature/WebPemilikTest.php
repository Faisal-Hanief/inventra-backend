<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengujian proteksi halaman web pemilik. */
class WebPemilikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(UserSeeder::class);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_petugas_gudang_tidak_bisa_masuk_web(): void
    {
        $this->post('/login', ['username' => 'gudang', 'password' => 'password123'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_pemilik_bisa_masuk_web(): void
    {
        $this->post('/login', ['username' => 'pemilik', 'password' => 'password123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::where('username', 'pemilik')->first());
    }
}
