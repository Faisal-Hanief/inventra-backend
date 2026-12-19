<?php

namespace App\Http\Controllers\Api;

use App\Models\Barang;
use App\Models\Perjalanan;
use App\Models\PerjalananMuatan;
use App\Models\PenjualanDetail;
use App\Services\StokService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerjalananController extends ApiController
{
    public function __construct(private StokService $stok)
    {
    }

    /** GET /api/v1/perjalanan?status=persiapan|berjalan|selesai */
    public function index(Request $request): JsonResponse
    {
        $q = Perjalanan::with('rute:id,kode,nama')->withCount(['muatan', 'penjualan']);
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return $this->ok($q->latest('id')->paginate(20));
    }

    /** POST /api/v1/perjalanan  { rute_id, tanggal_rencana? } */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rute_id' => ['required', 'exists:rute,id'],
            'tanggal_rencana' => ['nullable', 'date'],
        ]);

        $aktif = Perjalanan::where('rute_id', $data['rute_id'])
            ->whereIn('status', [Perjalanan::PERSIAPAN, Perjalanan::BERJALAN])->exists();
        if ($aktif) {
            return $this->gagal('Rute ini masih punya perjalanan yang belum selesai.');
        }

        $p = Perjalanan::create($data + ['status' => Perjalanan::PERSIAPAN, 'dibuat_oleh' => $request->user()->id]);

        return $this->ok($p->load('rute'), 'Perjalanan dibuat', 201);
    }

    /** GET /api/v1/perjalanan/{perjalanan}  -> muatan, terjual, sisa, toko */
    public function show(Perjalanan $perjalanan): JsonResponse
    {
        $perjalanan->load(['rute.customer', 'muatan.barang.jenisBarang', 'muatan.barang.satuan']);
        $terjual = $this->terjualPerBarang($perjalanan);

        $muatan = $perjalanan->muatan->map(function (PerjalananMuatan $m) use ($terjual) {
            $muat = $m->jumlah_muat;
            $jual = (float) ($terjual[$m->barang_id] ?? 0);
            return [
                'barang_id' => $m->barang_id,
                'kode_barang' => $m->barang->kode_barang,
                'nama' => $m->barang->nama,
                'satuan' => $m->barang->satuan?->nama,
                'harga_jual' => $m->barang->harga_jual !== null ? (float) $m->barang->harga_jual : null,
                'harga_per_kg' => (bool) $m->barang->harga_per_kg,
                'jumlah_pesanan' => (float) $m->jumlah_pesanan,
                'jumlah_cadangan' => (float) $m->jumlah_cadangan,
                'jumlah_muat' => $muat,
                'terjual' => $jual,
                'di_mobil' => round($muat - $jual, 2),
                'jumlah_sisa' => $m->jumlah_sisa !== null ? (float) $m->jumlah_sisa : null,
            ];
        });

        $dikunjungi = $perjalanan->penjualan()->pluck('customer_id')->filter()->unique();
        $toko = $perjalanan->rute->customer->map(fn ($c) => [
            'id' => $c->id,
            'nama_toko' => $c->nama_toko,
            'daerah' => $c->daerah,
            'urutan' => $c->urutan,
            'latitude' => $c->latitude,
            'longitude' => $c->longitude,
            'sudah_dicatat' => $dikunjungi->contains($c->id),
        ]);

        return $this->ok([
            'id' => $perjalanan->id,
            'rute' => $perjalanan->rute->only(['id', 'kode', 'nama']),
            'status' => $perjalanan->status,
            'tanggal_rencana' => $perjalanan->tanggal_rencana?->toDateString(),
            'tanggal_berangkat' => $perjalanan->tanggal_berangkat?->toIso8601String(),
            'tanggal_kembali' => $perjalanan->tanggal_kembali?->toIso8601String(),
            'nilai_nota' => (float) $perjalanan->penjualan()->sum('total'),
            'muatan' => $muatan,
            'toko' => $toko,
        ]);
    }

    /**
     * PUT /api/v1/perjalanan/{perjalanan}/muatan/{barang}  { jumlah_pesanan, jumlah_cadangan }
     * Stok gudang ikut berubah sebesar selisih muatan lama dan baru.
     */
    public function simpanMuatan(Request $request, Perjalanan $perjalanan, Barang $barang): JsonResponse
    {
        $data = $request->validate([
            'jumlah_pesanan' => ['required', 'numeric', 'min:0'],
            'jumlah_cadangan' => ['required', 'numeric', 'min:0'],
        ]);

        if ($perjalanan->status !== Perjalanan::PERSIAPAN) {
            return $this->gagal('Muatan hanya bisa diubah saat persiapan.');
        }

        $muatan = DB::transaction(function () use ($perjalanan, $barang, $data) {
            $m = PerjalananMuatan::firstOrNew(['perjalanan_id' => $perjalanan->id, 'barang_id' => $barang->id]);
            $lama = $m->exists ? $m->jumlah_muat : 0.0;
            $baru = (float) $data['jumlah_pesanan'] + (float) $data['jumlah_cadangan'];
            $delta = round($baru - $lama, 2);

            if ($delta > 0) {
                $this->stok->ubah($barang->id, -$delta, 'muat', $perjalanan, "Dimuat ke Rute {$perjalanan->rute->kode}");
            } elseif ($delta < 0) {
                $this->stok->ubah($barang->id, abs($delta), 'batal_muat', $perjalanan, "Muatan dikurangi Rute {$perjalanan->rute->kode}");
            }

            $m->fill($data)->save();
            return $m;
        });

        return $this->ok($muatan->load('barang'), 'Muatan disimpan');
    }

    /** DELETE /api/v1/perjalanan/{perjalanan}/muatan/{barang} -> stok kembali ke gudang */
    public function hapusMuatan(Perjalanan $perjalanan, Barang $barang): JsonResponse
    {
        if ($perjalanan->status !== Perjalanan::PERSIAPAN) {
            return $this->gagal('Muatan hanya bisa dihapus saat persiapan.');
        }

        DB::transaction(function () use ($perjalanan, $barang) {
            $m = PerjalananMuatan::where(['perjalanan_id' => $perjalanan->id, 'barang_id' => $barang->id])->firstOrFail();
            if ($m->jumlah_muat > 0) {
                $this->stok->ubah($barang->id, $m->jumlah_muat, 'batal_muat', $perjalanan, "Batal dimuat Rute {$perjalanan->rute->kode}");
            }
            $m->delete();
        });

        return $this->ok(null, 'Muatan dihapus, stok kembali ke gudang');
    }

    /** PATCH /api/v1/perjalanan/{perjalanan}/berangkat */
    public function berangkat(Perjalanan $perjalanan): JsonResponse
    {
        if ($perjalanan->status !== Perjalanan::PERSIAPAN) {
            return $this->gagal('Perjalanan ini sudah berangkat atau selesai.');
        }
        if (! $perjalanan->muatan()->exists()) {
            return $this->gagal('Belum ada barang yang dimuat.');
        }

        $perjalanan->update(['status' => Perjalanan::BERJALAN, 'tanggal_berangkat' => now()]);

        return $this->ok($perjalanan, 'Perjalanan berangkat, muatan dikunci');
    }

    /**
     * POST /api/v1/perjalanan/{perjalanan}/sisa
     * { items: [{barang_id, jumlah_sisa}], keterangan? }  keterangan wajib jika terjual + sisa != muat
     */
    public function catatSisa(Request $request, Perjalanan $perjalanan): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'distinct', 'exists:barang,id'],
            'items.*.jumlah_sisa' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        if ($perjalanan->status !== Perjalanan::BERJALAN) {
            return $this->gagal('Sisa hanya bisa dicatat saat perjalanan berjalan.');
        }

        $muatan = $perjalanan->muatan()->with('barang.jenisBarang')->get()->keyBy('barang_id');
        $input = collect($data['items'])->keyBy('barang_id');

        $kurang = $muatan->keys()->diff($input->keys());
        if ($kurang->isNotEmpty()) {
            return $this->gagal('Semua barang muatan harus diisi sisanya.', 422, ['barang_id' => $kurang->values()]);
        }

        $terjual = $this->terjualPerBarang($perjalanan);
        $selisih = [];
        foreach ($muatan as $id => $m) {
            $harus = round($m->jumlah_muat - (float) ($terjual[$id] ?? 0), 2);
            $sisa = round((float) $input[$id]['jumlah_sisa'], 2);
            if ($harus != $sisa) {
                $selisih[] = ['barang_id' => $id, 'nama' => $m->barang->nama, 'harus_sisa' => $harus, 'sisa_dihitung' => $sisa, 'selisih' => round($harus - $sisa, 2)];
            }
        }

        if ($selisih && empty($data['keterangan'])) {
            return $this->gagal('Ada selisih antara catatan dan barang yang kembali. Isi keterangan dulu.', 422, ['selisih' => $selisih]);
        }

        DB::transaction(function () use ($perjalanan, $muatan, $input, $data) {
            foreach ($muatan as $id => $m) {
                $sisa = (float) $input[$id]['jumlah_sisa'];
                $m->update(['jumlah_sisa' => $sisa]);
                if ($sisa > 0) {
                    $this->stok->ubah($id, $sisa, 'sisa_kembali', $perjalanan, "Sisa Rute {$perjalanan->rute->kode}");
                }
            }
            $perjalanan->update([
                'status' => Perjalanan::SELESAI,
                'tanggal_kembali' => now(),
                'keterangan_selisih' => $data['keterangan'] ?? null,
            ]);
        });

        return $this->ok(['selisih' => $selisih], 'Sisa dicatat, perjalanan selesai');
    }

    /** @return array<int, float> barang_id => total terjual */
    private function terjualPerBarang(Perjalanan $perjalanan): array
    {
        return PenjualanDetail::query()
            ->join('penjualan', 'penjualan.id', '=', 'penjualan_detail.penjualan_id')
            ->where('penjualan.perjalanan_id', $perjalanan->id)
            ->groupBy('penjualan_detail.barang_id')
            ->selectRaw('penjualan_detail.barang_id, SUM(penjualan_detail.jumlah) as total')
            ->pluck('total', 'barang_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }
}
