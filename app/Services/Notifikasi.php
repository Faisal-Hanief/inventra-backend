<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Perjalanan;
use App\Support\Format;

/**
 * Daftar hal yang perlu perhatian pemilik (isi sama dengan halaman Notifikasi di aplikasi mobile):
 * stok habis/menipis, barang masuk ada selisih (14 hari terakhir), perjalanan yang sedang berjalan.
 */
class Notifikasi
{
    /** @return array<int, array{jenis: string, judul: string, isi: string, url: string}> */
    public static function daftar(): array
    {
        $item = [];

        $stok = Barang::with(['jenisBarang', 'satuan'])->where('is_active', true)->perluPerhatian()
            ->orderByRaw('stok > 0')->orderByRaw('stok - stok_minimum')->get();
        foreach ($stok as $b) {
            $habis = (float) $b->stok <= 0;
            $item[] = [
                'jenis' => $habis ? 'habis' : 'menipis',
                'judul' => ($habis ? 'Stok habis: ' : 'Stok menipis: ') . $b->nama,
                'isi' => 'Sisa ' . Format::angka($b->stok) . ' ' . $b->satuan?->nama . ' · minimum ' . Format::angka($b->stok_minimum),
                'url' => route('barang.show', $b),
            ];
        }

        $selisih = BarangMasuk::with('distributor:id,nama')->where('ada_selisih', true)
            ->whereDate('tanggal_terima', '>=', now()->subDays(14))->latest('tanggal_terima')->get();
        foreach ($selisih as $m) {
            $item[] = [
                'jenis' => 'selisih',
                'judul' => 'Barang masuk ada selisih: ' . ($m->no_masuk ?? '#' . $m->id),
                'isi' => ($m->distributor?->nama ?? 'Distributor -') . ' · ' . Format::tanggal($m->tanggal_terima),
                'url' => route('barang-masuk.show', $m),
            ];
        }

        $jalan = Perjalanan::with('rute:id,kode,nama')->where('status', Perjalanan::BERJALAN)->latest('id')->get();
        foreach ($jalan as $p) {
            $item[] = [
                'jenis' => 'perjalanan',
                'judul' => 'Perjalanan berjalan: ' . ($p->rute?->nama ?: $p->rute?->kode),
                'isi' => 'Berangkat ' . ($p->tanggal_berangkat?->locale('id')->translatedFormat('j M, H:i') ?? '-') . ' · sisa barang belum dicatat',
                'url' => route('perjalanan.show', $p),
            ];
        }

        return $item;
    }
}
