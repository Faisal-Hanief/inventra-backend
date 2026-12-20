<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Perjalanan;
use App\Services\RingkasanDashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $periode = $request->query('periode') === 'tahunan' ? 'tahunan' : 'bulanan';
        $ringkasan = RingkasanDashboard::pemilik($periode);

        $aktif = Barang::with(['jenisBarang', 'satuan'])->where('is_active', true);

        return view('dashboard', [
            'periode' => $periode,
            'omzet' => $ringkasan['omzet'],
            'grafik' => $this->isiGrafik($ringkasan['omzet']['grafik'], $periode),
            'terlaris' => $ringkasan['terlaris'],
            'jumlahBarang' => (clone $aktif)->count(),
            'stokHabis' => (clone $aktif)->where('stok', '<=', 0)->count(),
            'stokMenipis' => (clone $aktif)->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum')->count(),
            // Habis dulu, lalu yang paling dekat ke batas minimum.
            'stokPerlu' => (clone $aktif)->perluPerhatian()
                ->orderByRaw('stok > 0')->orderByRaw('stok - stok_minimum')->limit(6)->get(),
            'barangMasuk' => BarangMasuk::with('distributor:id,nama')->withCount('detail')
                ->latest('tanggal_terima')->latest('id')->limit(5)->get(),
            'perjalanan' => Perjalanan::with('rute:id,kode,nama')->withCount(['muatan', 'penjualan'])
                ->whereIn('status', [Perjalanan::PERSIAPAN, Perjalanan::BERJALAN])
                ->latest('id')->get(),
        ]);
    }

    /** Lengkapi bulan/tahun yang belum ada penjualan dengan 0, agar grafik tidak bolong. */
    private function isiGrafik($grafik, string $periode): array
    {
        $ada = collect($grafik)->pluck('total', 'label');
        $label = $periode === 'tahunan'
            ? collect(range(2, 0))->map(fn ($i) => (string) now()->subYears($i)->year)
            : collect(range(5, 0))->map(fn ($i) => now()->subMonthsNoOverflow($i)->format('Y-m'));

        return $label->map(fn ($l) => ['label' => $l, 'total' => (float) ($ada[$l] ?? 0)])->all();
    }
}
