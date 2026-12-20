<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BarangMasuk;
use App\Models\Distributor;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Barang masuk dicatat dari aplikasi mobile; di web pemilik melihat dan memeriksa. */
class BarangMasukController extends Controller
{
    public function index(Request $request): View
    {
        $q = BarangMasuk::with(['distributor:id,nama'])->withCount('detail')->withSum('detail', 'jumlah_diterima');

        if ($s = trim((string) $request->query('cari'))) {
            $q->where(fn ($w) => $w->where('no_masuk', 'like', "%{$s}%")
                ->orWhere('no_dokumen', 'like', "%{$s}%")
                ->orWhere('no_tanda_terima', 'like', "%{$s}%")
                ->orWhere('nama_ekspedisi', 'like', "%{$s}%"));
        }
        if ($d = $request->query('distributor')) {
            $q->where('distributor_id', $d);
        }
        if ($dari = $request->query('dari')) {
            $q->whereDate('tanggal_terima', '>=', $dari);
        }
        if ($sampai = $request->query('sampai')) {
            $q->whereDate('tanggal_terima', '<=', $sampai);
        }
        if ($request->boolean('selisih')) {
            $q->where('ada_selisih', true);
        }

        return view('barang-masuk.index', [
            'data' => $q->latest('tanggal_terima')->latest('id')->paginate(20)->withQueryString(),
            'distributor' => Distributor::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function show(BarangMasuk $barangMasuk): View
    {
        return view('barang-masuk.show', [
            'bm' => $barangMasuk->load(['distributor', 'penerima:id,name', 'detail.barang.jenisBarang', 'detail.barang.satuan', 'foto']),
        ]);
    }
}
