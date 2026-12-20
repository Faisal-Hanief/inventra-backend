<?php

namespace App\Http\Controllers\Api;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\Perjalanan;
use App\Services\RingkasanDashboard;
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
            $data += RingkasanDashboard::pemilik($request->query('periode', 'bulanan'));
        } else {
            $data['barang_masuk_terakhir'] = BarangMasuk::with('distributor:id,nama')->withCount('detail')
                ->latest('id')->limit(3)->get(['id', 'no_masuk', 'no_dokumen', 'distributor_id', 'tanggal_terima', 'ada_selisih']);
        }

        return $this->ok($data);
    }
}
