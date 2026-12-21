<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Customer;
use App\Models\Distributor;
use App\Models\MutasiStok;
use App\Models\Penjualan;
use App\Models\Perjalanan;
use App\Models\PerjalananMuatan;
use App\Models\Rute;
use App\Models\User;
use App\Services\StokService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * DATA SIMULASI untuk demo & pengujian (BUKAN data asli Mega Buwana).
 * Mengisi ±3 bulan riwayat: barang masuk, perjalanan + penjualan (Rute A, B, C bergiliran), dan penyesuaian stok.
 * Semua transaksi lewat StokService agar stok dan riwayat mutasi konsisten.
 * Penanda: no. dokumen "SIM-…", catatan/alasan diawali "[SIMULASI]".
 *
 * Jalankan pada database bersih:
 *   php artisan migrate:fresh --seed
 *   php artisan db:seed --class=SimulasiSeeder
 */
class SimulasiSeeder extends Seeder
{
    private StokService $stok;
    private int $pemilik;
    private int $gudang;
    private int $noSj = 1;

    public function run(StokService $stok): void
    {
        if (Perjalanan::exists() || BarangMasuk::exists()) {
            throw new RuntimeException('Database sudah berisi transaksi. Jalankan "php artisan migrate:fresh --seed" dulu, lalu seeder ini.');
        }

        $this->stok = $stok;
        $this->pemilik = User::where('username', 'pemilik')->value('id');
        $this->gudang = User::where('username', 'gudang')->value('id') ?? $this->pemilik;
        mt_srand(2026);

        // Stok awal dianggap dicatat sebelum periode simulasi.
        MutasiStok::where('keterangan', 'Stok awal (data simulasi)')
            ->update(['created_at' => '2026-09-30 08:00:00', 'updated_at' => '2026-09-30 08:00:00']);

        $semuaRute = Rute::with(['customer' => fn ($q) => $q->where('is_active', true)])->orderBy('kode')->get()
            ->filter(fn ($r) => $r->customer->isNotEmpty())->values();
        $barang = Barang::where('is_active', true)->get()->keyBy('kode_barang');

        // Barang yang sering dibawa ke toko (kode => [pesanan min, maks])
        $laris = [
            'TRP-2X3' => [6, 14], 'TRP-3X4' => [5, 12], 'TRP-4X6' => [3, 8], 'TRP-5X7' => [2, 5],
            'TMB-1.5MM' => [4, 10], 'TMB-2MM' => [4, 10], 'TMB-4MM' => [1, 3], 'TMB-6MM' => [1, 3],
            'PEH-1.5M' => [1, 3], 'PEH-2M' => [1, 3], 'PEB-1M' => [1, 2], 'PLB-20X20' => [1, 3],
            'WRG-50M' => [2, 5], 'KRP-15M' => [2, 4], 'PKU-2IN' => [1, 3], 'KRG-75X115' => [1, 3],
        ];

        $hari = Carbon::parse('2026-10-02');
        $akhir = Carbon::parse('2026-12-18');
        $ke = 0;

        while ($hari->lte($akhir)) {
            $ke++;
            // Barang masuk kira-kira tiap 2 minggu, untuk barang yang stoknya mulai turun
            if ($ke % 4 === 1) {
                $this->barangMasuk($hari->copy()->setTime(9, 30), $barang, $ke === 5 || $ke === 17);
            }
            // Rute bergiliran A, B, C; tiap perjalanan mampir ke 4–7 toko (urut kunjungan)
            $rute = $semuaRute[($ke - 1) % $semuaRute->count()];
            $toko = $rute->customer->shuffle()->take(mt_rand(4, 7))->sortBy('urutan')->values();
            $this->perjalanan($hari->copy(), $rute, $toko, $barang, $laris, $ke === 7);

            // Stok opname sederhana
            if (in_array($ke, [8, 20], true)) {
                $this->penyesuaian($hari->copy()->setTime(18, 0), $barang, $ke);
            }

            $hari->addDays(mt_rand(2, 4));
        }

        // Satu perjalanan sedang disiapkan (muncul di dashboard sebagai perjalanan aktif)
        Carbon::setTestNow();
        Carbon::setTestNow(now()->setTime(8, 0));
        $rute = $semuaRute->first();
        $pj = Perjalanan::create([
            'rute_id' => $rute->id, 'status' => Perjalanan::PERSIAPAN,
            'tanggal_rencana' => now()->addDay()->toDateString(), 'dibuat_oleh' => $this->pemilik,
        ]);
        foreach (['TRP-2X3' => [8, 2], 'TRP-3X4' => [6, 2], 'TMB-2MM' => [5, 1]] as $kode => [$pesan, $cad]) {
            $this->muat($pj, $rute, $barang[$kode], $pesan, $cad);
        }

        Carbon::setTestNow();
        $this->command?->info('Data simulasi selesai: ' . Perjalanan::count() . ' perjalanan, ' . Penjualan::count() . ' nota, ' . BarangMasuk::count() . ' barang masuk.');
    }

    private function barangMasuk(Carbon $waktu, $barang, bool $selisih): void
    {
        Carbon::setTestNow($waktu);

        // Pilih 2–4 barang yang stoknya paling dekat ke batas minimum
        $pilih = $barang->map(fn ($b) => $b->refresh())
            ->sortBy(fn ($b) => (float) $b->stok / max(1, (float) $b->stok_minimum))
            ->take(mt_rand(2, 4));

        // Kelompokkan per distributor (pembagian ini simulasi, bukan data mitra)
        $kelompok = $pilih->groupBy(fn ($b) => $b->harga_per_kg ? 'CV Mega Anugerah Plastik' : 'CV Adika Makmur Prakasa');

        foreach ($kelompok as $namaDistributor => $isi) {
            $distributor = Distributor::firstWhere('nama', $namaDistributor);
            $bm = BarangMasuk::create([
                'no_masuk' => BarangMasuk::nomorBaru($waktu->toDateString()),
                'no_dokumen' => sprintf('SIM-SJ-%04d', $this->noSj++),
                'distributor_id' => $distributor?->id,
                'tanggal_terima' => $waktu->toDateString(),
                'asal_pengiriman' => $distributor?->kota,
                'nama_pengantar' => 'Sopir distributor (simulasi)',
                'nama_penerima' => 'Petugas Gudang',
                'diterima_oleh' => $this->gudang,
                'ada_selisih' => false,
                'catatan' => '[SIMULASI] Data contoh untuk pengujian.',
            ]);

            $adaSelisih = false;
            foreach ($isi->values() as $i => $b) {
                $dokumen = $b->harga_per_kg ? mt_rand(10, 20) : mt_rand(30, 60);
                $kurang = ($selisih && $i === 0) ? mt_rand(1, 2) : 0;
                $terima = $dokumen - $kurang;
                $adaSelisih = $adaSelisih || $kurang > 0;

                $bm->detail()->create([
                    'barang_id' => $b->id,
                    'jumlah_dokumen' => $dokumen,
                    'jumlah_diterima' => $terima,
                    'selisih' => $kurang,
                    'berat_kg' => $b->harga_per_kg ? round($dokumen * mt_rand(195, 225) / 10, 1) : null,
                ]);
                $this->stok->ubah($b->id, $terima, 'masuk', $bm, 'Barang masuk ' . $bm->no_masuk, $this->gudang);
            }

            if ($adaSelisih) {
                $bm->update(['ada_selisih' => true, 'catatan' => '[SIMULASI] Kemasan kurang dari surat jalan, sudah dikonfirmasi ke distributor.']);
            }
        }
    }

    private function perjalanan(Carbon $hari, Rute $rute, $toko, $barang, array $laris, bool $adaSelisih): void
    {
        // Persiapan & muat (pagi)
        Carbon::setTestNow($hari->copy()->setTime(6, 30));
        $pj = Perjalanan::create([
            'rute_id' => $rute->id, 'status' => Perjalanan::PERSIAPAN,
            'tanggal_rencana' => $hari->toDateString(), 'dibuat_oleh' => $this->pemilik,
        ]);

        $kode = array_keys($laris);
        shuffle($kode);
        $muatan = [];
        foreach (array_slice($kode, 0, mt_rand(4, 6)) as $k) {
            [$min, $maks] = $laris[$k];
            $m = $this->muat($pj, $rute, $barang[$k], mt_rand($min, $maks), mt_rand(0, max(1, intdiv($maks, 4))));
            if ($m) {
                $muatan[$k] = $m;
            }
        }
        if (! $muatan) {
            $pj->delete();
            return;
        }

        Carbon::setTestNow($hari->copy()->setTime(7, 0));
        $pj->update(['status' => Perjalanan::BERJALAN, 'tanggal_berangkat' => now()]);

        // Penjualan di tiap toko
        $sisa = array_map(fn ($m) => $m->jumlah_muat, $muatan);
        foreach ($toko as $t => $customer) {
            Carbon::setTestNow($hari->copy()->setTime(9, 0)->addMinutes(intdiv(420 * $t, max(1, count($toko))) + mt_rand(0, 25)));
            $items = [];
            foreach ($muatan as $k => $m) {
                $b = $barang[$k];
                // Toko terakhir mengambil sebagian besar sisa pesanan, toko lain sebagian
                $maks = (int) floor($sisa[$k] - (float) $m->jumlah_cadangan * ($t === count($toko) - 1 ? 0.5 : 1));
                if ($maks <= 0 || mt_rand(0, 9) < 3) {
                    continue;
                }
                $jumlah = $t === count($toko) - 1 ? $maks : mt_rand(1, max(1, intdiv($maks, 2) + 1));
                $sisa[$k] -= $jumlah;

                if ($b->harga_per_kg) {
                    $berat = array_map(fn () => mt_rand(195, 225) / 10, range(1, $jumlah));
                    $total = round(array_sum($berat), 1);
                    $items[] = ['barang_id' => $b->id, 'jumlah' => $jumlah, 'berat_kg' => $total, 'rincian_berat' => $berat,
                        'harga_satuan' => $b->harga_jual, 'subtotal' => round($total * $b->harga_jual)];
                } else {
                    $items[] = ['barang_id' => $b->id, 'jumlah' => $jumlah, 'harga_satuan' => $b->harga_jual,
                        'subtotal' => $jumlah * $b->harga_jual];
                }
            }
            if (! $items) {
                continue;
            }

            $nota = Penjualan::create([
                'no_penjualan' => Penjualan::nomorBaru($hari->toDateString()),
                'perjalanan_id' => $pj->id,
                'customer_id' => $customer->id,
                'tanggal' => $hari->toDateString(),
                'metode_bayar' => mt_rand(0, 1) ? 'cash' : 'tempo',
                'total' => array_sum(array_column($items, 'subtotal')),
                'catatan' => '[SIMULASI]',
                'dicatat_oleh' => $this->pemilik,
            ]);
            foreach ($items as $it) {
                $nota->detail()->create($it);
            }
        }

        // Mobil kembali: catat sisa (satu perjalanan sengaja ada selisih)
        Carbon::setTestNow($hari->copy()->setTime(17, 15));
        $keterangan = null;
        foreach ($muatan as $k => $m) {
            $kembali = max(0, round($sisa[$k], 2));
            if ($adaSelisih && $keterangan === null && $kembali >= 1 && ! $barang[$k]->harga_per_kg) {
                $kembali -= 1;
                $keterangan = "[SIMULASI] 1 {$barang[$k]->nama} rusak terkena hujan di perjalanan.";
            }
            $m->update(['jumlah_sisa' => $kembali]);
            if ($kembali > 0) {
                $this->stok->ubah($barang[$k]->id, $kembali, 'sisa_kembali', $pj, "Sisa Rute {$rute->kode}", $this->pemilik);
            }
        }
        $pj->update(['status' => Perjalanan::SELESAI, 'tanggal_kembali' => now(), 'keterangan_selisih' => $keterangan]);
    }

    private function muat(Perjalanan $pj, Rute $rute, Barang $b, int $pesanan, int $cadangan): ?PerjalananMuatan
    {
        $ada = (int) floor((float) $b->refresh()->stok);
        $pesanan = min($pesanan, $ada);
        $cadangan = min($cadangan, $ada - $pesanan);
        if ($pesanan + $cadangan <= 0) {
            return null;
        }
        $this->stok->ubah($b->id, -($pesanan + $cadangan), 'muat', $pj, "Dimuat ke Rute {$rute->kode}", $this->pemilik);

        return PerjalananMuatan::create([
            'perjalanan_id' => $pj->id, 'barang_id' => $b->id,
            'jumlah_pesanan' => $pesanan, 'jumlah_cadangan' => $cadangan,
        ]);
    }

    private function penyesuaian(Carbon $waktu, $barang, int $ke): void
    {
        Carbon::setTestNow($waktu);
        $contoh = $ke === 8
            ? ['TRP-2X3' => [-1, 'Stok opname: 1 pcs sobek di gudang'], 'PKU-2IN' => [-1, 'Stok opname: 1 dus basah, tidak layak jual']]
            : ['TMB-2MM' => [1, 'Stok opname: ditemukan 1 roll terselip di rak belakang']];

        foreach ($contoh as $kode => [$ubah, $alasan]) {
            $b = $barang[$kode]->refresh();
            $this->stok->sesuaikan($b->id, max(0, (float) $b->stok + $ubah), "[SIMULASI] {$alasan}", $this->pemilik);
        }
    }
}
