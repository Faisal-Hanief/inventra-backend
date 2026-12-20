<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangAlias;
use Illuminate\Support\Collection;

/**
 * Mencocokkan nama di dokumen (tulisan tangan / cetakan distributor) dengan data di sistem.
 * Urutan: kamus alias (hasil koreksi pengguna) -> nama sama persis -> kemiripan teks.
 */
class PencocokNama
{
    private ?Collection $barang = null;

    public static function normal(?string $s): string
    {
        $s = mb_strtolower((string) $s);
        $s = str_replace(['×', '*'], 'x', $s);
        $s = preg_replace('/(\d)\s*x\s*(\d)/', '$1x$2', $s);   // "2 x 3" -> "2x3"
        $s = preg_replace('/(\d),(\d)/', '$1.$2', $s);          // "1,5" -> "1.5"
        $s = preg_replace('/[^a-z0-9.x ]+/', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    public static function skor(string $a, string $b): float
    {
        $a = self::normal($a);
        $b = self::normal($b);
        if ($a === '' || $b === '') {
            return 0;
        }
        if ($a === $b) {
            return 100;
        }
        similar_text($a, $b, $persen);
        // Ukuran/angka harus sama: "terpal 2x3" tidak boleh cocok ke "terpal 3x4"
        preg_match_all('/\d+(?:\.\d+)?(?:x\d+(?:\.\d+)?)?/', $a, $angkaA);
        preg_match_all('/\d+(?:\.\d+)?(?:x\d+(?:\.\d+)?)?/', $b, $angkaB);
        if ($angkaA[0] && $angkaB[0] && array_intersect($angkaA[0], $angkaB[0]) === []) {
            $persen -= 40;
        }
        return max(0, $persen);
    }

    /** @return array{barang_id:int, nama:string, kode_barang:string, satuan:?string, yakin:int, sumber:string}|null */
    public function barang(string $namaDokumen, ?int $distributorId = null): ?array
    {
        $kunci = self::normal($namaDokumen);
        if ($kunci === '') {
            return null;
        }

        $alias = BarangAlias::with('barang.jenisBarang', 'barang.satuan')
            ->where(fn ($q) => $q->where('distributor_id', $distributorId)->orWhereNull('distributor_id'))
            ->get()
            ->first(fn ($a) => self::normal($a->nama_di_dokumen) === $kunci);
        if ($alias) {
            return $this->bentuk($alias->barang, 100, 'kamus');
        }

        $this->barang ??= Barang::with('jenisBarang', 'satuan')->get();
        $terbaik = null;
        $nilai = 0;
        foreach ($this->barang as $b) {
            $s = max(self::skor($namaDokumen, $b->nama), self::skor($namaDokumen, $b->kode_barang));
            if ($s > $nilai) {
                $nilai = $s;
                $terbaik = $b;
            }
        }

        return $terbaik && $nilai >= 60 ? $this->bentuk($terbaik, (int) round($nilai), 'kemiripan') : null;
    }

    /** "CV Adika Makmur Prakasa" -> "amp"; badan usaha (CV/PT/UD/TB/Toko) diabaikan. */
    public static function inisial(string $s): string
    {
        $kata = array_filter(explode(' ', self::normal($s)), fn ($k) => ! in_array($k, ['cv', 'pt', 'ud', 'tb', 'toko', 'tk']));
        return implode('', array_map(fn ($k) => $k[0], $kata));
    }

    /** Skor nama + kemungkinan singkatan: "CV AM" cocok ke "CV Adika Makmur Prakasa" (skor 70, tetap perlu dicek). */
    public static function skorNama(string $teks, string $calon): float
    {
        $skor = self::skor($teks, $calon);
        $kata = array_values(array_filter(explode(' ', self::normal($teks)), fn ($k) => ! in_array($k, ['cv', 'pt', 'ud', 'tb', 'toko', 'tk'])));
        $singkat = implode('', $kata);
        $tampakSingkatan = $kata !== [] && preg_match('/^[a-z]{2,4}$/', $singkat)
            && (count($kata) === 1 || max(array_map('strlen', $kata)) === 1);
        if ($tampakSingkatan && str_starts_with(self::inisial($calon), $singkat)) {
            $skor = max($skor, 70);
        }
        return $skor;
    }

    /** Cari baris paling mirip dari daftar ($kolom = nama kolom teks). */
    public static function terdekat(?string $teks, Collection $daftar, string $kolom, int $minimal = 60): ?array
    {
        if (! $teks) {
            return null;
        }
        $hasil = $daftar->map(fn ($r) => ['baris' => $r, 'skor' => self::skorNama($teks, (string) $r->{$kolom})])
            ->sortByDesc('skor')->first();

        return $hasil && $hasil['skor'] >= $minimal
            ? ['id' => $hasil['baris']->id, 'nama' => $hasil['baris']->{$kolom}, 'yakin' => (int) round($hasil['skor'])]
            : null;
    }

    private function bentuk(Barang $b, int $yakin, string $sumber): array
    {
        return [
            'barang_id' => $b->id,
            'nama' => $b->nama,
            'kode_barang' => $b->kode_barang,
            'satuan' => $b->satuan?->nama,
            'yakin' => $yakin,
            'sumber' => $sumber,
        ];
    }
}
