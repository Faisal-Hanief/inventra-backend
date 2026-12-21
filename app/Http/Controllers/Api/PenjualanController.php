<?php

namespace App\Http\Controllers\Api;

use App\Models\AiScan;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\Perjalanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenjualanController extends ApiController
{
    /** GET /api/v1/perjalanan/{perjalanan}/penjualan */
    public function index(Perjalanan $perjalanan): JsonResponse
    {
        return $this->ok(
            $perjalanan->penjualan()->with(['customer:id,nama_toko,daerah', 'detail.barang.jenisBarang'])->latest('id')->get()
        );
    }

    /**
     * POST /api/v1/perjalanan/{perjalanan}/penjualan  (khusus pemilik)
     * { customer_id?, tanggal, metode_bayar: cash|tempo, catatan?, ai_scan_id?,
     *   items: [{barang_id, jumlah, harga_satuan, sudah_dicek?, rincian_berat?: [kg, kg, ...]}] }
     * Barang harga_per_kg: jumlah = banyak bal (= isi rincian_berat), harga_satuan = per kg,
     * subtotal = total kg x harga per kg.
     * Stok gudang TIDAK berubah (sudah berkurang saat dimuat). Yang dicek: muatan di mobil.
     */
    public function store(Request $request, Perjalanan $perjalanan): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customer,id'],
            'tanggal' => ['required', 'date'],
            'metode_bayar' => ['required', 'in:cash,tempo'],
            'catatan' => ['nullable', 'string'],
            'ai_scan_id' => ['nullable', 'exists:ai_scan,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'distinct', 'exists:barang,id'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'items.*.sudah_dicek' => ['nullable', 'boolean'],
            'items.*.rincian_berat' => ['nullable', 'array', 'min:1'],
            'items.*.rincian_berat.*' => ['numeric', 'gt:0'],
        ]);

        $penjualan = DB::transaction(function () use ($data, $perjalanan, $request) {
            // Kunci perjalanan agar dua pencatatan bersamaan tidak melebihi muatan
            $p = Perjalanan::whereKey($perjalanan->id)->lockForUpdate()->first();
            if ($p->status !== Perjalanan::BERJALAN) {
                abort(response()->json(['status' => 'error', 'success' => false, 'message' => 'Penjualan hanya bisa dicatat saat perjalanan berjalan.'], 422));
            }

            $muatan = $p->muatan()->with('barang.jenisBarang')->get()->keyBy('barang_id');
            $sudahTerjual = PenjualanDetail::join('penjualan', 'penjualan.id', '=', 'penjualan_detail.penjualan_id')
                ->where('penjualan.perjalanan_id', $p->id)
                ->groupBy('penjualan_detail.barang_id')
                ->selectRaw('penjualan_detail.barang_id, SUM(penjualan_detail.jumlah) as total')
                ->pluck('total', 'barang_id');

            $errors = [];
            foreach ($data['items'] as $idx => $i) {
                $m = $muatan[$i['barang_id']] ?? null;
                if (! $m) {
                    $errors["items.{$idx}.barang_id"] = ['Barang ini tidak ada di muatan mobil.'];
                    continue;
                }
                if ($m->barang->harga_per_kg) {
                    if (empty($i['rincian_berat'])) {
                        $errors["items.{$idx}.rincian_berat"] = ["Isi berat tiap bal untuk {$m->barang->nama}."];
                        continue;
                    }
                    $data['items'][$idx]['jumlah'] = $i['jumlah'] = count($i['rincian_berat']);
                }
                $diMobil = round($m->jumlah_muat - (float) ($sudahTerjual[$i['barang_id']] ?? 0), 2);
                if ($i['jumlah'] > $diMobil) {
                    $errors["items.{$idx}.jumlah"] = ["Melebihi barang di mobil. {$m->barang->nama} tersisa {$diMobil}."];
                }
            }
            if ($errors) {
                abort(response()->json(['status' => 'error', 'success' => false, 'message' => 'Jumlah penjualan belum sesuai muatan.', 'errors' => $errors], 422));
            }

            $total = 0;
            $penjualan = Penjualan::create([
                'no_penjualan' => Penjualan::nomorBaru($data['tanggal']),
                'perjalanan_id' => $p->id,
                'customer_id' => $data['customer_id'] ?? null,
                'tanggal' => $data['tanggal'],
                'metode_bayar' => $data['metode_bayar'],
                'catatan' => $data['catatan'] ?? null,
                'ai_scan_id' => $data['ai_scan_id'] ?? null,
                'dicatat_oleh' => $request->user()->id,
            ]);

            foreach ($data['items'] as $i) {
                $perKg = (bool) $muatan[$i['barang_id']]->barang->harga_per_kg;
                $berat = $perKg ? round(array_sum($i['rincian_berat']), 2) : null;
                $subtotal = round(($perKg ? $berat : $i['jumlah']) * $i['harga_satuan'], 2);
                $total += $subtotal;
                $penjualan->detail()->create([
                    'barang_id' => $i['barang_id'],
                    'jumlah' => $i['jumlah'],
                    'berat_kg' => $berat,
                    'rincian_berat' => $perKg ? array_map('floatval', $i['rincian_berat']) : null,
                    'harga_satuan' => $i['harga_satuan'],
                    'subtotal' => $subtotal,
                    'sudah_dicek' => $i['sudah_dicek'] ?? false,
                ]);
            }
            $penjualan->update(['total' => round($total, 2)]);

            if (! empty($data['ai_scan_id'])) {
                AiScan::whereKey($data['ai_scan_id'])->update([
                    'status' => 'dikonfirmasi',
                    'hasil_dikonfirmasi' => json_encode($data['items']),
                ]);
            }

            return $penjualan;
        });

        return $this->ok($penjualan->load(['customer', 'detail.barang.jenisBarang']), 'Penjualan dicatat', 201);
    }
}
