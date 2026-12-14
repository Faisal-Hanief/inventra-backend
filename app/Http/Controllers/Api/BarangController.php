<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\BarangResource;
use App\Models\Barang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarangController extends ApiController
{
    /**
     * GET /api/v1/barang?search=terpal&jenis_id=1&status=menipis|habis|aman|perlu
     */
    public function index(Request $request): JsonResponse
    {
        $q = Barang::with(['jenisBarang', 'satuan'])->where('is_active', true);

        if ($s = $request->query('search')) {
            $q->where(function ($w) use ($s) {
                $w->where('kode_barang', 'like', "%{$s}%")
                    ->orWhere('ukuran', 'like', "%{$s}%")
                    ->orWhere('merek', 'like', "%{$s}%")
                    ->orWhereHas('jenisBarang', fn ($j) => $j->where('nama', 'like', "%{$s}%"));
            });
        }

        if ($jenis = $request->query('jenis_id')) {
            $q->where('jenis_barang_id', $jenis);
        }

        match ($request->query('status')) {
            'habis' => $q->where('stok', '<=', 0),
            'menipis' => $q->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum'),
            'aman' => $q->whereColumn('stok', '>', 'stok_minimum'),
            'perlu' => $q->whereColumn('stok', '<=', 'stok_minimum'),
            default => null,
        };

        $barang = $q->orderBy('jenis_barang_id')->orderBy('kode_barang')->get();

        return $this->ok(BarangResource::collection($barang));
    }

    /** GET /api/v1/barang/{barang} */
    public function show(Barang $barang): JsonResponse
    {
        return $this->ok(new BarangResource($barang->load(['jenisBarang', 'satuan'])));
    }

    /** GET /api/v1/barang/kode/{kode}  -> dipakai setelah scan QR */
    public function byKode(string $kode): JsonResponse
    {
        $barang = Barang::with(['jenisBarang', 'satuan'])
            ->where('kode_barang', strtoupper(trim($kode)))
            ->first();

        if (! $barang) {
            return $this->gagal("Barang dengan kode {$kode} tidak ditemukan.", 404);
        }

        return $this->ok(new BarangResource($barang));
    }

    /** GET /api/v1/barang/{barang}/riwayat?limit=30 */
    public function riwayat(Request $request, Barang $barang): JsonResponse
    {
        $limit = min((int) $request->query('limit', 30), 100);

        $mutasi = $barang->mutasi()->with('user:id,name')->limit($limit)->get()->map(fn ($m) => [
            'id' => $m->id,
            'jenis' => $m->jenis,
            'jumlah' => (float) $m->jumlah,
            'stok_sebelum' => (float) $m->stok_sebelum,
            'stok_sesudah' => (float) $m->stok_sesudah,
            'keterangan' => $m->keterangan,
            'oleh' => $m->user?->name,
            'waktu' => $m->created_at?->toIso8601String(),
        ]);

        return $this->ok($mutasi);
    }

    /** PATCH /api/v1/barang/{barang}/stok-minimum  { stok_minimum }  (khusus pemilik) */
    public function updateStokMinimum(Request $request, Barang $barang): JsonResponse
    {
        $data = $request->validate(['stok_minimum' => ['required', 'numeric', 'min:0']]);
        $barang->update($data);

        return $this->ok(new BarangResource($barang->load(['jenisBarang', 'satuan'])), 'Stok minimum diperbarui');
    }
}
