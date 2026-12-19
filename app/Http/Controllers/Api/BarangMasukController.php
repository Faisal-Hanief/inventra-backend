<?php

namespace App\Http\Controllers\Api;

use App\Models\AiScan;
use App\Models\BarangAlias;
use App\Models\BarangMasuk;
use App\Services\StokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BarangMasukController extends ApiController
{
    public function __construct(private StokService $stok)
    {
    }

    /** GET /api/v1/barang-masuk?dari=2026-12-01&sampai=2026-12-31&selisih=1 */
    public function index(Request $request): JsonResponse
    {
        $q = BarangMasuk::with(['distributor:id,nama', 'penerima:id,name'])->withCount('detail');

        if ($d = $request->query('dari')) {
            $q->whereDate('tanggal_terima', '>=', $d);
        }
        if ($s = $request->query('sampai')) {
            $q->whereDate('tanggal_terima', '<=', $s);
        }
        if ($request->boolean('selisih')) {
            $q->where('ada_selisih', true);
        }

        return $this->ok($q->latest('tanggal_terima')->latest('id')->paginate(20));
    }

    /** GET /api/v1/barang-masuk/{barangMasuk} */
    public function show(BarangMasuk $barangMasuk): JsonResponse
    {
        $barangMasuk->load(['distributor', 'penerima:id,name', 'detail.barang.jenisBarang', 'detail.barang.satuan', 'foto']);
        $barangMasuk->foto->each(fn ($f) => $f->url = Storage::url($f->path));

        return $this->ok($barangMasuk);
    }

    /**
     * POST /api/v1/barang-masuk  (JSON atau multipart/form-data jika ada foto)
     * items[]: barang_id, jumlah_dokumen, jumlah_diterima, jumlah_kemasan?, satuan_kemasan?, nama_di_dokumen?
     * foto[]: file gambar, foto_jenis[]: surat_jalan|tanda_terima_ekspedisi|barang|lainnya
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'no_dokumen' => ['nullable', 'string', 'max:50'],
            'distributor_id' => ['nullable', 'exists:distributor,id'],
            'tanggal_terima' => ['required', 'date'],
            'asal_pengiriman' => ['nullable', 'string', 'max:100'],
            'nama_ekspedisi' => ['nullable', 'string', 'max:150'],
            'no_tanda_terima' => ['nullable', 'string', 'max:50'],
            'nama_pengantar' => ['required', 'string', 'max:100'],
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_kendaraan' => ['nullable', 'string', 'max:20'],
            'jumlah_coli' => ['nullable', 'integer', 'min:0'],
            'ongkos_ekspedisi' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
            'ai_scan_id' => ['nullable', 'exists:ai_scan,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'distinct', 'exists:barang,id'],
            'items.*.jumlah_dokumen' => ['required', 'numeric', 'min:0'],
            'items.*.jumlah_diterima' => ['required', 'numeric', 'min:0'],
            'items.*.jumlah_kemasan' => ['nullable', 'numeric', 'min:0'],
            'items.*.berat_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.satuan_kemasan' => ['nullable', 'string', 'max:20'],
            'items.*.nama_di_dokumen' => ['nullable', 'string', 'max:200'],
            'foto' => ['nullable', 'array', 'max:6'],
            'foto.*' => ['image', 'max:5120'],
            'foto_jenis' => ['nullable', 'array'],
            'foto_jenis.*' => ['in:surat_jalan,tanda_terima_ekspedisi,barang,lainnya'],
        ]);

        $bm = DB::transaction(function () use ($data, $request) {
            $items = $data['items'];
            $adaSelisih = collect($items)->contains(fn ($i) => round($i['jumlah_dokumen'] - $i['jumlah_diterima'], 2) != 0);

            $bm = BarangMasuk::create(collect($data)->except(['items', 'foto', 'foto_jenis'])->all() + [
                'no_masuk' => BarangMasuk::nomorBaru($data['tanggal_terima']),
                'diterima_oleh' => $request->user()->id,
                'ada_selisih' => $adaSelisih,
            ]);

            foreach ($items as $i) {
                $bm->detail()->create([
                    'barang_id' => $i['barang_id'],
                    'jumlah_dokumen' => $i['jumlah_dokumen'],
                    'jumlah_diterima' => $i['jumlah_diterima'],
                    'selisih' => round($i['jumlah_dokumen'] - $i['jumlah_diterima'], 2),
                    'berat_kg' => $i['berat_kg'] ?? null,
                    'jumlah_kemasan' => $i['jumlah_kemasan'] ?? null,
                    'satuan_kemasan' => $i['satuan_kemasan'] ?? null,
                ]);

                if ($i['jumlah_diterima'] > 0) {
                    $this->stok->ubah($i['barang_id'], (float) $i['jumlah_diterima'], 'masuk', $bm,
                        'Barang masuk ' . $bm->no_masuk);
                }

                // Kamus nama barang: scan berikutnya dari distributor yang sama langsung cocok
                if (! empty($i['nama_di_dokumen'])) {
                    BarangAlias::updateOrCreate(
                        ['distributor_id' => $bm->distributor_id, 'nama_di_dokumen' => $i['nama_di_dokumen']],
                        ['barang_id' => $i['barang_id']],
                    );
                }
            }

            foreach ($request->file('foto', []) as $idx => $file) {
                $bm->foto()->create([
                    'path' => $file->store('barang-masuk/' . $bm->id, 'public'),
                    'jenis' => $data['foto_jenis'][$idx] ?? 'lainnya',
                ]);
            }

            if (! empty($data['ai_scan_id'])) {
                AiScan::whereKey($data['ai_scan_id'])->update([
                    'status' => 'dikonfirmasi',
                    'hasil_dikonfirmasi' => json_encode($items),
                ]);
            }

            return $bm;
        });

        return $this->ok(
            $bm->load(['detail.barang.jenisBarang', 'detail.barang.satuan', 'foto']),
            $bm->ada_selisih ? 'Barang masuk dicatat, ada selisih dengan dokumen' : 'Barang masuk dicatat',
            201,
        );
    }
}
