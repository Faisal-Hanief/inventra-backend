<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangMasukDetail;
use App\Models\MutasiStok;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Support\Format;
use Illuminate\Support\Carbon;

/**
 * Menyusun isi laporan dalam bentuk tabel umum, supaya satu data
 * bisa ditampilkan di layar, PDF, maupun Excel tanpa ditulis ulang.
 *
 * Bentuk hasil:
 * [ 'judul', 'periode', 'ringkasan' => [label => nilai], 'tabel' => [[ 'judul', 'kolom' => [[label, tipe]], 'baris' => [[...]] ]] ]
 * tipe kolom: teks | angka | rupiah
 */
class LaporanService
{
    public const JENIS = [
        'stok' => 'Laporan stok barang',
        'penjualan' => 'Laporan penjualan',
        'barang-masuk' => 'Laporan barang masuk',
        'mutasi' => 'Laporan pergerakan stok',
    ];

    public function buat(string $jenis, Carbon $dari, Carbon $sampai): array
    {
        $dari = $dari->copy()->startOfDay();
        $sampai = $sampai->copy()->endOfDay();

        $isi = match ($jenis) {
            'stok' => $this->stok(),
            'penjualan' => $this->penjualan($dari, $sampai),
            'barang-masuk' => $this->barangMasuk($dari, $sampai),
            'mutasi' => $this->mutasi($dari, $sampai),
        };

        return [
            'jenis' => $jenis,
            'judul' => self::JENIS[$jenis],
            'periode' => $jenis === 'stok'
                ? 'Per ' . Format::tanggal(now())
                : Format::tanggal($dari) . ' – ' . Format::tanggal($sampai),
            'dibuat' => now()->locale('id')->translatedFormat('j F Y, H:i'),
            ...$isi,
        ];
    }

    /** Posisi stok saat ini (tidak bergantung periode). */
    private function stok(): array
    {
        $barang = Barang::with(['jenisBarang', 'satuan'])->where('is_active', true)
            ->orderBy('jenis_barang_id')->orderBy('kode_barang')->get();

        $status = ['aman' => 'Aman', 'menipis' => 'Menipis', 'habis' => 'Habis'];

        return [
            'ringkasan' => [
                'Jumlah barang aktif' => $barang->count(),
                'Stok aman' => $barang->where('status_stok', 'aman')->count(),
                'Stok menipis' => $barang->where('status_stok', 'menipis')->count(),
                'Stok habis' => $barang->where('status_stok', 'habis')->count(),
            ],
            'tabel' => [[
                'judul' => 'Daftar stok',
                'kolom' => [['Kode', 'teks'], ['Barang', 'teks'], ['Merek', 'teks'], ['Satuan', 'teks'], ['Stok', 'angka'], ['Stok minimum', 'angka'], ['Harga jual', 'rupiah'], ['Status', 'teks']],
                'baris' => $barang->map(fn ($b) => [
                    $b->kode_barang, $b->nama, $b->merek ?? '-', $b->satuan?->nama,
                    (float) $b->stok, (float) $b->stok_minimum,
                    $b->harga_jual !== null ? (float) $b->harga_jual : null,
                    $status[$b->status_stok] . ($b->harga_per_kg ? ' · harga per kg' : ''),
                ])->all(),
            ]],
        ];
    }

    private function penjualan(Carbon $dari, Carbon $sampai): array
    {
        $nota = Penjualan::with(['customer:id,nama_toko,daerah', 'perjalanan.rute:id,kode,nama'])
            ->whereBetween('tanggal', [$dari, $sampai])->orderBy('tanggal')->orderBy('id')->get();

        $perBarang = PenjualanDetail::join('penjualan', 'penjualan.id', '=', 'penjualan_detail.penjualan_id')
            ->whereBetween('penjualan.tanggal', [$dari, $sampai])
            ->groupBy('penjualan_detail.barang_id')
            ->selectRaw('penjualan_detail.barang_id, SUM(penjualan_detail.jumlah) as jumlah, SUM(penjualan_detail.berat_kg) as berat, SUM(penjualan_detail.subtotal) as omzet')
            ->orderByDesc('omzet')->get();
        $barang = Barang::with(['jenisBarang', 'satuan'])->whereIn('id', $perBarang->pluck('barang_id'))->get()->keyBy('id');

        $total = (float) $nota->sum('total');

        return [
            'ringkasan' => [
                'Jumlah nota' => $nota->count(),
                'Total penjualan' => Format::rupiah($total),
                'Cash (nota putih)' => Format::rupiah($nota->where('metode_bayar', 'cash')->sum('total')),
                'Tempo (nota merah)' => Format::rupiah($nota->where('metode_bayar', 'tempo')->sum('total')),
            ],
            'tabel' => [
                [
                    'judul' => 'Rekap per barang',
                    'kolom' => [['Kode', 'teks'], ['Barang', 'teks'], ['Terjual', 'angka'], ['Satuan', 'teks'], ['Berat (kg)', 'angka'], ['Omzet', 'rupiah'], ['Porsi', 'teks']],
                    'baris' => $perBarang->map(function ($r) use ($barang, $total) {
                        $b = $barang[$r->barang_id] ?? null;
                        return [
                            $b?->kode_barang, $b?->nama, (float) $r->jumlah, $b?->satuan?->nama,
                            $r->berat ? (float) $r->berat : null, (float) $r->omzet,
                            $total > 0 ? Format::angka(round($r->omzet / $total * 100, 1)) . '%' : '-',
                        ];
                    })->all(),
                ],
                [
                    'judul' => 'Daftar nota',
                    'kolom' => [['No. penjualan', 'teks'], ['Tanggal', 'teks'], ['Rute', 'teks'], ['Toko', 'teks'], ['Daerah', 'teks'], ['Cara bayar', 'teks'], ['Total', 'rupiah']],
                    'baris' => $nota->map(fn ($n) => [
                        $n->no_penjualan, Format::tanggal($n->tanggal),
                        $n->perjalanan?->rute?->nama ?: $n->perjalanan?->rute?->kode,
                        $n->customer?->nama_toko ?? '-', $n->customer?->daerah ?? '-',
                        ucfirst($n->metode_bayar), (float) $n->total,
                    ])->all(),
                ],
            ],
        ];
    }

    private function barangMasuk(Carbon $dari, Carbon $sampai): array
    {
        $detail = BarangMasukDetail::with(['barangMasuk.distributor:id,nama', 'barang.jenisBarang', 'barang.satuan'])
            ->whereHas('barangMasuk', fn ($q) => $q->whereBetween('tanggal_terima', [$dari, $sampai]))
            ->get()
            ->sortBy(fn ($d) => [$d->barangMasuk->tanggal_terima, $d->barang_masuk_id])->values();

        $penerimaan = $detail->pluck('barangMasuk')->unique('id');

        return [
            'ringkasan' => [
                'Jumlah penerimaan' => $penerimaan->count(),
                'Baris barang' => $detail->count(),
                'Penerimaan ada selisih' => $penerimaan->where('ada_selisih', true)->count(),
                'Distributor' => $penerimaan->pluck('distributor_id')->filter()->unique()->count(),
            ],
            'tabel' => [[
                'judul' => 'Rincian barang masuk',
                'kolom' => [['No. masuk', 'teks'], ['Tanggal', 'teks'], ['Distributor', 'teks'], ['No. surat jalan', 'teks'], ['Barang', 'teks'], ['Di surat jalan', 'angka'], ['Diterima', 'angka'], ['Selisih', 'angka'], ['Satuan', 'teks']],
                'baris' => $detail->map(fn ($d) => [
                    $d->barangMasuk->no_masuk, Format::tanggal($d->barangMasuk->tanggal_terima),
                    $d->barangMasuk->distributor?->nama ?? '-', $d->barangMasuk->no_dokumen ?? '-',
                    $d->barang?->nama, (float) $d->jumlah_dokumen, (float) $d->jumlah_diterima, (float) $d->selisih, $d->barang?->satuan?->nama,
                ])->all(),
            ]],
        ];
    }

    /**
     * Pergerakan stok per barang dalam periode:
     * stok akhir periode = stok sekarang − perubahan setelah periode,
     * stok awal = stok akhir − perubahan selama periode.
     */
    private function mutasi(Carbon $dari, Carbon $sampai): array
    {
        $dalam = MutasiStok::whereBetween('created_at', [$dari, $sampai])
            ->selectRaw('barang_id, jenis, SUM(jumlah) as total')->groupBy('barang_id', 'jenis')->get()
            ->groupBy('barang_id');
        $setelah = MutasiStok::where('created_at', '>', $sampai)
            ->selectRaw('barang_id, SUM(jumlah) as total')->groupBy('barang_id')->pluck('total', 'barang_id');

        $barang = Barang::with(['jenisBarang', 'satuan'])
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $dalam->keys()))
            ->orderBy('jenis_barang_id')->orderBy('kode_barang')->get();

        $baris = $barang->map(function ($b) use ($dalam, $setelah) {
            $j = ($dalam[$b->id] ?? collect())->pluck('total', 'jenis')->map(fn ($v) => (float) $v);
            $akhir = round((float) $b->stok - (float) ($setelah[$b->id] ?? 0), 2);
            $berubah = $j->sum();
            // Keluar bersih ke perjalanan = dimuat − batal muat − sisa kembali (nilai muat negatif di tabel mutasi)
            $keluar = -(($j['muat'] ?? 0) + ($j['batal_muat'] ?? 0) + ($j['sisa_kembali'] ?? 0));
            return [
                $b->kode_barang, $b->nama, $b->satuan?->nama,
                round($akhir - $berubah, 2), $j['masuk'] ?? 0, round($keluar, 2), $j['penyesuaian'] ?? 0, $akhir,
            ];
        });

        return [
            'ringkasan' => [
                'Barang dengan pergerakan' => $dalam->count(),
                'Total masuk' => Format::angka($baris->sum(fn ($r) => $r[4])),
                'Total keluar (terjual)' => Format::angka($baris->sum(fn ($r) => $r[5])),
                'Total penyesuaian' => Format::angka($baris->sum(fn ($r) => $r[6])),
            ],
            'tabel' => [[
                'judul' => 'Pergerakan stok per barang',
                'kolom' => [['Kode', 'teks'], ['Barang', 'teks'], ['Satuan', 'teks'], ['Stok awal', 'angka'], ['Masuk', 'angka'], ['Keluar', 'angka'], ['Penyesuaian', 'angka'], ['Stok akhir', 'angka']],
                'baris' => $baris->all(),
            ]],
            'catatan' => 'Keluar = dimuat ke mobil dikurangi batal muat dan sisa yang kembali ke gudang.',
        ];
    }
}
