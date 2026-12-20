<?php

namespace App\Http\Controllers\Api;

use App\Models\AiScan;
use App\Models\BarangAlias;
use App\Models\Customer;
use App\Models\Distributor;
use App\Models\Perjalanan;
use App\Services\GeminiService;
use App\Services\PencocokNama;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

/**
 * Scan AI: membaca foto nota kuning (penjualan) atau surat jalan (barang masuk),
 * lalu mengembalikan saran isian. Tidak ada data stok/penjualan yang disimpan di sini:
 * pengguna memeriksa dan menyimpan lewat form biasa (dengan ai_scan_id).
 */
class ScanController extends ApiController
{
    private const INSTRUKSI_NOTA = <<<'TXT'
Ini foto nota penjualan tulisan tangan (lembar kuning) dari toko grosir Mega Buwana / Mega Pancing di Lampung.
Baca isinya dan jawab HANYA dengan JSON berikut, tanpa teks lain:
{
  "nama_pembeli": string|null,      // nama toko/pembeli yang ditulis setelah "Kepada", "Tuan", atau "Toko"
  "daerah": string|null,            // tulisan di bawah nama pembeli (nama daerah)
  "tanggal": "YYYY-MM-DD"|null,
  "metode_bayar": "cash"|"tempo"|null,  // isi hanya jika tertulis jelas (mis. "lunas", "cash", "tempo"); jika tidak, null
  "items": [
    {"nama": string, "jumlah": number, "satuan": string|null, "harga_satuan": number|null, "subtotal": number|null, "ada_tanda_x": boolean,
     "rincian_berat": [number]|null}
  ],
  "total": number|null,
  "catatan_pembacaan": string|null  // bagian yang tidak terbaca atau meragukan
}
Aturan: abaikan nomor nota yang tercetak. Angka uang ditulis tanpa titik pemisah ribuan (42000, bukan 42.000).
Jumlah boleh desimal (mis. 2.5 kg). "ada_tanda_x" = true jika baris barang diberi tanda silang/centang.
Barang yang dijual per bal lalu ditimbang (PE, tambang besar, polibag) biasanya ditulis berat tiap bal satu per satu,
mis. "20,1 + 20,5 + 21,2": isi "rincian_berat" dengan [20.1, 20.5, 21.2], "jumlah" = banyak bal, "harga_satuan" = harga per kg.
Untuk barang lain "rincian_berat" = null.
Jangan menebak: jika tidak terbaca, isi null.
TXT;

    private const INSTRUKSI_SURAT_JALAN = <<<'TXT'
Ini foto dokumen pengiriman barang ke gudang toko Mega Buwana (disebut juga Mega Pancing) di Lampung.
Bisa berupa (a) SURAT JALAN / NOTA dari distributor, atau (b) TANDA TERIMA dari jasa EKSPEDISI
(kop surat nama ekspedisi, kolom PENGIRIM/PENERIMA, JUMLAH, CARA PACKING, NAMA BARANG).
Jawab HANYA dengan JSON berikut, tanpa teks lain:
{
  "jenis_dokumen": "surat_jalan"|"tanda_terima_ekspedisi",
  "nama_distributor": string|null,  // (a) nama perusahaan di kop; (b) isi kolom PENGIRIM (bukan nama ekspedisi)
  "kota_asal": string|null,         // kota pengirim
  "no_surat_jalan": string|null,    // hanya untuk (a)
  "nama_ekspedisi": string|null,    // hanya untuk (b): nama ekspedisi di kop
  "no_tanda_terima": string|null,   // hanya untuk (b): nomor dokumen ekspedisi
  "tanggal": "YYYY-MM-DD"|null,     // tahun 2 digit "26" berarti 2026; jika tahun tidak jelas, isi null
  "nama_pengantar": string|null,    // sopir/pengirim jika tertulis
  "no_kendaraan": string|null,
  "items": [
    {"nama": string, "jumlah": number|null, "satuan": string|null, "jumlah_kemasan": number|null, "satuan_kemasan": string|null, "berat_kg": number|null}
  ],
  "catatan_pembacaan": string|null  // sebutkan bagian yang tidak terbaca/meragukan, dalam bahasa Indonesia singkat
}
Aturan:
- "jumlah" = angka pada satuan utama (kg, pcs, roll). Jika dokumen hanya menulis banyak kemasan (mis. "10 bal"),
  isi jumlah_kemasan=10, satuan_kemasan="bal", dan "jumlah"=null.
- Jika ada kolom KG, isi berat_kg. Jumlah boleh desimal.
- Tulisan tangan: salin apa adanya (mis. "Waring 100 mtr"), jangan diganti nama lain.
- Abaikan stempel seperti "ISI TIDAK DIPERIKSA". Jangan menebak: jika tidak terbaca, isi null.
TXT;

    /** POST /api/v1/scan  (multipart) foto, jenis: nota_penjualan|surat_jalan, perjalanan_id?, distributor_id? */
    public function baca(Request $request, GeminiService $ai, PencocokNama $cocok): JsonResponse
    {
        $data = $request->validate([
            'foto' => ['required', 'image', 'max:8192'],
            'jenis' => ['required', 'in:nota_penjualan,surat_jalan'],
            'perjalanan_id' => ['nullable', 'exists:perjalanan,id'],
            'distributor_id' => ['nullable', 'exists:distributor,id'],
        ]);

        $path = $request->file('foto')->store('scan', 'public');
        $scan = AiScan::create([
            'jenis' => $data['jenis'],
            'foto_path' => $path,
            'status' => 'diproses',
            'user_id' => $request->user()->id,
        ]);

        try {
            $hasil = $ai->bacaGambar(
                storage_path('app/public/' . $path),
                $request->file('foto')->getMimeType() ?? 'image/jpeg',
                $data['jenis'] === 'nota_penjualan' ? self::INSTRUKSI_NOTA : self::INSTRUKSI_SURAT_JALAN,
            );
        } catch (RuntimeException $e) {
            $scan->update(['status' => 'gagal', 'error' => $e->getMessage()]);
            return $this->gagal($e->getMessage(), 422);
        } catch (Throwable $e) {
            // Error tak terduga tetap dicatat agar bisa dianalisis (akurasi & keandalan Scan AI)
            report($e);
            $scan->update(['status' => 'gagal', 'error' => mb_substr(class_basename($e) . ': ' . $e->getMessage(), 0, 500)]);
            return $this->gagal('Scan gagal karena kesalahan tak terduga. Coba lagi atau isi manual.', 500);
        }

        $scan->update(['status' => 'berhasil', 'hasil_json' => $hasil]);

        // Cocokkan hasil baca dengan data di sistem
        $distributorId = $data['distributor_id'] ?? null;
        $saran = [];
        if ($data['jenis'] === 'surat_jalan') {
            $dist = PencocokNama::terdekat($hasil['nama_distributor'] ?? null, Distributor::where('is_active', true)->get(), 'nama');
            $saran['distributor'] = $dist;
            $distributorId ??= $dist['id'] ?? null;
        } else {
            $tokoQuery = Customer::where('is_active', true);
            if (! empty($data['perjalanan_id'])) {
                $tokoQuery->where('rute_id', Perjalanan::find($data['perjalanan_id'])->rute_id);
            }
            $saran['toko'] = PencocokNama::terdekat($hasil['nama_pembeli'] ?? null, $tokoQuery->get(), 'nama_toko', 55);
        }

        $saran['items'] = collect($hasil['items'] ?? [])->map(fn ($i) => [
            'nama_dokumen' => (string) ($i['nama'] ?? ''),
            'jumlah' => is_numeric($i['jumlah'] ?? null) ? (float) $i['jumlah'] : null,
            'harga_satuan' => is_numeric($i['harga_satuan'] ?? null) ? (float) $i['harga_satuan'] : null,
            'ada_tanda_x' => (bool) ($i['ada_tanda_x'] ?? false),
            'rincian_berat' => collect($i['rincian_berat'] ?? [])->filter(fn ($b) => is_numeric($b) && $b > 0)->map(fn ($b) => (float) $b)->values(),
            'jumlah_kemasan' => is_numeric($i['jumlah_kemasan'] ?? null) ? (float) $i['jumlah_kemasan'] : null,
            'berat_kg' => is_numeric($i['berat_kg'] ?? null) ? (float) $i['berat_kg'] : null,
            'barang' => $cocok->barang((string) ($i['nama'] ?? ''), $distributorId),
        ])->values();

        return $this->ok([
            'ai_scan_id' => $scan->id,
            'jenis' => $data['jenis'],
            'hasil' => $hasil,
            'saran' => $saran,
        ], 'Dokumen terbaca. Periksa sebelum menyimpan.');
    }

    /** POST /api/v1/barang-alias  { nama_di_dokumen, barang_id, distributor_id? }  dipanggil saat pengguna mengoreksi */
    public function simpanAlias(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_di_dokumen' => ['required', 'string', 'max:200'],
            'barang_id' => ['required', 'exists:barang,id'],
            'distributor_id' => ['nullable', 'exists:distributor,id'],
        ]);

        $alias = BarangAlias::updateOrCreate(
            ['distributor_id' => $data['distributor_id'] ?? null, 'nama_di_dokumen' => trim($data['nama_di_dokumen'])],
            ['barang_id' => $data['barang_id']],
        );

        return $this->ok($alias, 'Nama barang diingat untuk scan berikutnya', 201);
    }
}
