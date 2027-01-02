<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\JenisBarang;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Website profil Mega Buwana (publik, tanpa login). Harga dan stok sengaja tidak dikirim ke tampilan. */
class ProfilController extends Controller
{
    public function beranda(): View
    {
        return view('profil.beranda', [
            'produk' => $this->produkAktif()->take(6),
            'fotoMobil' => $this->foto(config('profil.foto_mobil')),
        ]);
    }

    public function produk(): View
    {
        return view('profil.produk', ['produk' => $this->produkAktif()]);
    }

    public function tentang(): View
    {
        return view('profil.tentang', ['fotoToko' => $this->foto(config('profil.foto_toko'))]);
    }

    public function galeri(): View
    {
        $galeri = collect(config('profil.galeri'))
            ->map(fn (string $judul, string $berkas) => ['judul' => $judul, 'foto' => $this->foto($berkas)])
            ->values();

        return view('profil.galeri', ['galeri' => $galeri]);
    }

    public function kontak(): View
    {
        return view('profil.kontak');
    }

    /** Jenis barang yang punya barang aktif, beserta daftar ukurannya. */
    private function produkAktif(): Collection
    {
        return JenisBarang::query()
            ->whereHas('barang', fn ($q) => $q->where('is_active', true))
            ->with(['barang' => fn ($q) => $q->where('is_active', true)->select('id', 'jenis_barang_id', 'ukuran')])
            ->orderBy('id')
            ->get()
            ->map(fn (JenisBarang $jenis) => [
                'nama' => $jenis->nama,
                'foto' => $this->foto(Str::slug($jenis->nama).'.jpg'),
                'ukuran' => $jenis->barang->pluck('ukuran')
                    ->map(fn (string $ukuran) => preg_replace('/(?<=\d)\s*x\s*(?=\d)/i', ' × ', $ukuran))
                    ->unique()
                    ->sort(SORT_NATURAL)
                    ->values(),
            ])
            ->toBase();
    }

    /**
     * Foto asli di public/images/mega-buwana/ (jpg, jpeg, png, atau webp) selalu diutamakan.
     * Jika belum ada, dipakai ilustrasi dengan nama yang sama. Jika keduanya tidak ada, null.
     */
    private function foto(?string $berkas): ?string
    {
        if (! $berkas) {
            return null;
        }

        $folder = 'images/mega-buwana';
        $nama = pathinfo($berkas, PATHINFO_FILENAME);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ekstensi) {
            if (is_file(public_path("{$folder}/{$nama}.{$ekstensi}"))) {
                return asset("{$folder}/{$nama}.{$ekstensi}");
            }
        }

        $ilustrasi = "{$folder}/ilustrasi/{$nama}.svg";

        return is_file(public_path($ilustrasi)) ? asset($ilustrasi) : null;
    }
}
