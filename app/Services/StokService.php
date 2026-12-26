<?php

namespace App\Services;

use App\Exceptions\StokTidakCukupException;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\PenyesuaianStok;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat yang boleh mengubah kolom barang.stok.
 * Dipakai oleh controller web maupun API, jadi aturan stok selalu sama.
 */
class StokService
{
    /**
     * @param float  $jumlah  positif = menambah, negatif = mengurangi
     * @param string $jenis   masuk | muat | batal_muat | sisa_kembali | penyesuaian
     */
    public function ubah(int $barangId, float $jumlah, string $jenis, ?Model $referensi = null, ?string $keterangan = null, ?int $userId = null): MutasiStok
    {
        return DB::transaction(function () use ($barangId, $jumlah, $jenis, $referensi, $keterangan, $userId) {
            // Kunci baris barang agar dua pengguna tidak mengubah stok bersamaan
            $barang = Barang::whereKey($barangId)->lockForUpdate()->firstOrFail();

            // Penyesuaian boleh merapikan sisa desimal lama; perubahan lain wajib bulat untuk satuan selain kg
            if ($jenis !== 'penyesuaian') {
                $this->pastikanBulat($barang, $jumlah, 'jumlah');
            }

            $sebelum = (float) $barang->stok;
            $sesudah = round($sebelum + $jumlah, 2);

            if ($sesudah < 0) {
                throw new StokTidakCukupException($barang->nama, $sebelum, abs($jumlah));
            }

            $barang->update(['stok' => $sesudah]);

            return MutasiStok::create([
                'barang_id' => $barang->id,
                'jenis' => $jenis,
                'jumlah' => round($jumlah, 2),
                'stok_sebelum' => $sebelum,
                'stok_sesudah' => $sesudah,
                'referensi_type' => $referensi?->getMorphClass(),
                'referensi_id' => $referensi?->getKey(),
                'user_id' => $userId ?? Auth::id(),
                'keterangan' => $keterangan,
            ]);
        });
    }

    /** Penyesuaian stok: set stok ke jumlah fisik (khusus pemilik). */
    public function sesuaikan(int $barangId, float $stokFisik, string $alasan, ?int $userId = null): PenyesuaianStok
    {
        return DB::transaction(function () use ($barangId, $stokFisik, $alasan, $userId) {
            $barang = Barang::whereKey($barangId)->lockForUpdate()->firstOrFail();
            $this->pastikanBulat($barang, $stokFisik, 'stok_fisik');
            $sistem = (float) $barang->stok;
            $selisih = round($stokFisik - $sistem, 2);

            $penyesuaian = PenyesuaianStok::create([
                'barang_id' => $barang->id,
                'stok_sistem' => $sistem,
                'stok_fisik' => $stokFisik,
                'selisih' => $selisih,
                'alasan' => $alasan,
                'dilakukan_oleh' => $userId ?? Auth::id(),
            ]);

            if ($selisih != 0) {
                $this->ubah($barang->id, $selisih, 'penyesuaian', $penyesuaian, $alasan, $userId);
            }

            return $penyesuaian;
        });
    }

    /** Tolak angka pecahan untuk barang yang satuannya tidak bisa dipecah (pcs, roll, bal, dus, set). */
    private function pastikanBulat(Barang $barang, float $angka, string $kolom): void
    {
        $satuan = $barang->satuan;
        if ($satuan && ! $satuan->bolehDesimal() && abs($angka - round($angka)) > 0.00001) {
            throw ValidationException::withMessages([
                $kolom => "Jumlah {$barang->nama} harus bilangan bulat karena satuannya {$satuan->nama}.",
            ]);
        }
    }
}
