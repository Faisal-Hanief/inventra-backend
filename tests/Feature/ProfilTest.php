<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\JenisBarang;
use App\Models\Satuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_semua_halaman_profil_terbuka_tanpa_login(): void
    {
        foreach (['beranda', 'produk', 'tentang', 'galeri', 'kontak'] as $halaman) {
            $this->get(route('profil.'.$halaman))->assertOk()->assertSee('Mega Buwana');
        }
    }

    public function test_produk_menampilkan_barang_aktif_tanpa_harga(): void
    {
        $this->buatBarang('Terpal', 'TRP', '2x3', true);
        $this->buatBarang('Barang Lama', 'LAM', '9x9', false);

        $this->get(route('profil.produk'))
            ->assertOk()
            ->assertSee('Terpal')
            ->assertSee('2 × 3')
            ->assertDontSee('Barang Lama')
            ->assertDontSee('98765')
            ->assertDontSee('98.765');
    }

    public function test_produk_tanpa_foto_memakai_ilustrasi(): void
    {
        $this->buatBarang('Karung', 'KRG', '75 x 115', true);

        $this->get(route('profil.produk'))->assertOk()->assertSee('karung.', false);
    }

    private function buatBarang(string $jenis, string $kode, string $ukuran, bool $aktif): void
    {
        Barang::create([
            'jenis_barang_id' => JenisBarang::create(['nama' => $jenis, 'kode_prefix' => $kode])->id,
            'satuan_id' => Satuan::firstOrCreate(['nama' => 'pcs'])->id,
            'ukuran' => $ukuran,
            'harga_jual' => 98765,
            'stok' => 10,
            'is_active' => $aktif,
        ]);
    }
}
