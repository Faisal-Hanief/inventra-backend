<?php

namespace Tests\Feature;

use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeamananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UserSeeder::class);
    }

    public function test_security_headers_terpasang(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
    public function test_login_dibatasi_setelah_10_percobaan(): void
{
    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/v1/login', [
            'username' => 'pemilik',
            'password' => 'salah123',
        ])->assertStatus(401);
    }

    $this->postJson('/api/v1/login', [
        'username' => 'pemilik',
        'password' => 'salah123',
    ])->assertStatus(429);
}
      
}
