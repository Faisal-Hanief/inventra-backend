<?php

namespace App\Http\Controllers\Api;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Perjalanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends ApiController
{
    /** GET /api/v1/dashboard?periode=bulanan|tahunan  (isi berbeda untuk pemilik dan petugas gudang) */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = [
            'stok' => [
                'habis' => Barang::where('is_active', true)->where('stok', '<=', 0)->count(),
                'menipis' => Barang::where('is_active', true)->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum')->count(),
            ],
            'perjalanan_aktif' => Perjalanan::with('rute:id,kode')
                ->whereIn('status', [Perjalanan::PERSIAPAN, Perjalanan::BERJALAN])
                ->withCount('muatan')->get(['id', 'rute_id', 'status', 'tanggal_rencana', 'tanggal_berangkat']),
        ];

        if ($user->isPemilik()) {
            $data += $this->ringkasanPemilik($request->query('periode', 'bulanan'));
        } else {
            $data['barang_masuk_terakhir'] = BarangMasuk::with('distributor:id,nama')->withCount('detail')
                ->latest('id')->limit(3)->get(['id', 'no_masuk', 'no_dokumen', 'distributor_id', 'tanggal_terima', 'ada_selisih']);
        }

        return $this->ok($data);
    }

    private function ringkasanPemilik(string $periode): array
    {
        $tahunan = $periode === 'tahunan';
        $mulai = $tahunan ? now()->startOfYear() : now()->startOfMonth();
        $akhir = $tahunan ? now()->endOfYear() : now()->endOfMonth();
        $lalu = $tahunan
            ? [now()->subYear()->startOfYear(), now()->subYear()->endOfYear()]
            : [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()];

        $omzet = (float) Penjualan::whereBetween('tanggal', [$mulai, $akhir])->sum('total');
        $omzetLalu = (float) Penjualan::whereBetween('tanggal', $lalu)->sum('total');

        $grafik = $tahunan
            ? Penjualan::selectRaw('YEAR(tanggal) as label, SUM(total) as total')
                ->where('tanggal', '>=', now()->subYears(2)->startOfYear())
                ->groupBy('label')->orderBy('label')->get()
            : Penjualan::selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as label, SUM(total) as total")
                ->where('tanggal', '>=', now()->subMonths(5)->startOfMonth())
                ->groupBy('label')->orderBy('label')->get();

        $terlaris = PenjualanDetail::join('penjualan', 'penjualan.id', '=', 'penjualan_detail.penjualan_id')
            ->whereBetween('penjualan.tanggal', [$mulai, $akhir])
            ->groupBy('penjualan_detail.barang_id')
            ->selectRaw('penjualan_detail.barang_id, SUM(penjualan_detail.jumlah) as jumlah, SUM(penjualan_detail.subtotal) as omzet')
            ->orderByDesc('omzet')->limit(5)->get()
            ->map(function ($r) {
                $b = Barang::with(['jenisBarang', 'satuan'])->find($r->barang_id);
                return ['barang_id' => $r->barang_id, 'nama' => $b?->nama, 'jumlah' => (float) $r->jumlah, 'satuan' => $b?->satuan?->nama, 'omzet' => (float) $r->omzet];
            });

        return [
            'omzet' => [
                'periode' => $tahunan ? 'tahunan' : 'bulanan',
                'total' => $omzet,
                'cash' => (float) Penjualan::whereBetween('tanggal', [$mulai, $akhir])->where('metode_bayar', 'cash')->sum('total'),
                'tempo' => (float) Penjualan::whereBetween('tanggal', [$mulai, $akhir])->where('metode_bayar', 'tempo')->sum('total'),
                'perubahan_persen' => $omzetLalu > 0 ? round(($omzet - $omzetLalu) / $omzetLalu * 100, 1) : null,
                'grafik' => $grafik->map(fn ($g) => ['label' => (string) $g->label, 'total' => (float) $g->total]),
            ],
            'terlaris' => $terlaris,
        ];
    }
}
