<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PenjualanDetail;
use App\Models\Perjalanan;
use App\Models\Rute;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Perjalanan & penjualan dicatat dari aplikasi mobile; di web pemilik memantau hasilnya. */
class PerjalananController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'semua');

        $q = Perjalanan::with('rute:id,kode,nama')
            ->withCount(['muatan', 'penjualan'])
            ->withSum('penjualan', 'total');

        if (in_array($status, [Perjalanan::PERSIAPAN, Perjalanan::BERJALAN, Perjalanan::SELESAI], true)) {
            $q->where('status', $status);
        }
        if ($r = $request->query('rute')) {
            $q->where('rute_id', $r);
        }
        if ($dari = $request->query('dari')) {
            $q->whereDate('tanggal_rencana', '>=', $dari);
        }
        if ($sampai = $request->query('sampai')) {
            $q->whereDate('tanggal_rencana', '<=', $sampai);
        }

        return view('perjalanan.index', [
            'data' => $q->latest('tanggal_rencana')->latest('id')->paginate(20)->withQueryString(),
            'rute' => Rute::orderBy('kode')->get(['id', 'kode', 'nama']),
            'status' => $status,
            'hitung' => Perjalanan::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Perjalanan $perjalanan): View
    {
        $perjalanan->load([
            'rute.customer',
            'muatan.barang.jenisBarang', 'muatan.barang.satuan',
            'penjualan' => fn ($q) => $q->with(['customer:id,nama_toko,daerah', 'detail.barang.jenisBarang', 'detail.barang.satuan'])->orderBy('id'),
        ]);

        $terjual = PenjualanDetail::whereIn('penjualan_id', $perjalanan->penjualan->pluck('id'))
            ->selectRaw('barang_id, SUM(jumlah) as total')->groupBy('barang_id')->pluck('total', 'barang_id');

        $muatan = $perjalanan->muatan->map(function ($m) use ($terjual) {
            $muat = $m->jumlah_muat;
            $jual = (float) ($terjual[$m->barang_id] ?? 0);
            $sisa = $m->jumlah_sisa !== null ? (float) $m->jumlah_sisa : null;
            return (object) [
                'barang' => $m->barang,
                'pesanan' => (float) $m->jumlah_pesanan,
                'cadangan' => (float) $m->jumlah_cadangan,
                'muat' => $muat,
                'terjual' => $jual,
                'sisa' => $sisa,
                // Selisih hanya dihitung setelah sisa dicatat: muat - terjual - sisa
                'selisih' => $sisa === null ? null : round($muat - $jual - $sisa, 2),
            ];
        });

        $sudahDikunjungi = $perjalanan->penjualan->pluck('customer_id')->filter()->unique();

        return view('perjalanan.show', [
            'pj' => $perjalanan,
            'muatan' => $muatan,
            'toko' => $perjalanan->rute?->customer ?? collect(),
            'sudahDikunjungi' => $sudahDikunjungi,
        ]);
    }
}
