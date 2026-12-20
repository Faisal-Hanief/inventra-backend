<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;

/** Ringkasan omzet & barang terlaris untuk pemilik (dipakai API mobile dan web). */
class RingkasanDashboard
{
    public static function pemilik(string $periode): array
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
