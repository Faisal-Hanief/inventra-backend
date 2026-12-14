<?php

namespace App\Http\Controllers\Api;

use App\Models\MutasiStok;
use App\Services\StokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StokController extends ApiController
{
    /** POST /api/v1/penyesuaian-stok  { barang_id, stok_fisik, alasan }  (khusus pemilik) */
    public function sesuaikan(Request $request, StokService $stok): JsonResponse
    {
        $data = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'stok_fisik' => ['required', 'numeric', 'min:0'],
            'alasan' => ['required', 'string', 'min:5'],
        ]);

        $p = $stok->sesuaikan($data['barang_id'], (float) $data['stok_fisik'], $data['alasan']);

        return $this->ok($p->load('barang'), 'Stok disesuaikan', 201);
    }

    /** GET /api/v1/mutasi-stok?barang_id=&jenis=&dari=&sampai= */
    public function mutasi(Request $request): JsonResponse
    {
        $q = MutasiStok::with(['barang.jenisBarang', 'user:id,name']);

        foreach (['barang_id', 'jenis'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }
        if ($d = $request->query('dari')) {
            $q->whereDate('created_at', '>=', $d);
        }
        if ($s = $request->query('sampai')) {
            $q->whereDate('created_at', '<=', $s);
        }

        return $this->ok($q->latest('id')->paginate(30));
    }
}
