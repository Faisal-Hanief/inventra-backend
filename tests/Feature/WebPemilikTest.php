<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JenisBarang;
use App\Models\Penjualan;
use App\Models\Perjalanan;
use App\Models\Rute;
use App\Models\Satuan;
use App\Models\User;
use Database\Seeders\SatuanJenisSeeder;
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
        $this->seed([UserSeeder::class, SatuanJenisSeeder::class]);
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

    public function test_stok_satuan_roll_wajib_bilangan_bulat(): void
    {
        $pemilik = User::where('username', 'pemilik')->first();
        $data = [
            'jenis_barang_id' => JenisBarang::where('nama', 'Karpet Lantai')->value('id'),
            'ukuran' => '2x20m',
            'satuan_id' => Satuan::where('nama', 'roll')->value('id'),
            'stok_minimum' => 20,
            'stok_awal' => 99.98,
        ];

        $this->actingAs($pemilik)->post('/barang', $data)->assertSessionHasErrors('stok_awal');

        $data['stok_awal'] = 100;
        $this->actingAs($pemilik)->post('/barang', $data)->assertSessionHasNoErrors();
    }

    public function test_detail_perjalanan_menampilkan_peta_rute(): void
    {
        $pemilik = User::where('username', 'pemilik')->first();
        $rute = Rute::create(['kode' => 'R-T', 'nama' => 'Rute uji']);
        $tokoA = Customer::create(['rute_id' => $rute->id, 'nama_toko' => 'Toko A', 'latitude' => -5.39, 'longitude' => 105.26, 'urutan' => 1]);
        Customer::create(['rute_id' => $rute->id, 'nama_toko' => 'Toko B', 'latitude' => -5.40, 'longitude' => 105.27, 'urutan' => 2]);
        $pj = Perjalanan::create(['rute_id' => $rute->id, 'status' => 'berjalan', 'dibuat_oleh' => $pemilik->id]);
        Penjualan::create([
            'no_penjualan' => 'PJ-UJI-001', 'perjalanan_id' => $pj->id, 'customer_id' => $tokoA->id,
            'tanggal' => now()->toDateString(), 'metode_bayar' => 'cash', 'total' => 0, 'dicatat_oleh' => $pemilik->id,
        ]);

        $this->actingAs($pemilik)->get("/perjalanan/{$pj->id}")
            ->assertOk()
            ->assertSee('Peta rute')
            ->assertSee('id="peta-rute"', false)
            ->assertSee('&quot;sudah&quot;:true', false)
            ->assertSee('&quot;sudah&quot;:false', false);
    }
}
