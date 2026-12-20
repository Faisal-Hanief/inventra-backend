<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Format angka & tanggal untuk tampilan web (gaya Indonesia). */
class Format
{
    public static function rupiah(float|int|string|null $nilai): string
    {
        return 'Rp' . number_format((float) $nilai, 0, ',', '.');
    }

    /** Rp1,5 jt / Rp840 rb untuk kartu ringkas */
    public static function rupiahSingkat(float|int|string|null $nilai): string
    {
        $n = (float) $nilai;
        return match (true) {
            $n >= 1_000_000_000 => 'Rp' . self::angka(round($n / 1_000_000_000, 1)) . ' M',
            $n >= 1_000_000 => 'Rp' . self::angka(round($n / 1_000_000, 1)) . ' jt',
            $n >= 1_000 => 'Rp' . self::angka(round($n / 1_000)) . ' rb',
            default => 'Rp' . self::angka($n),
        };
    }

    /** 20.00 -> "20", 61.70 -> "61,7" */
    public static function angka(float|int|string|null $nilai): string
    {
        $n = (float) $nilai;
        $desimal = floor($n) == $n ? 0 : (round($n, 1) == round($n, 2) ? 1 : 2);
        return number_format($n, $desimal, ',', '.');
    }

    public static function tanggal(mixed $tgl, bool $denganHari = false): string
    {
        if (! $tgl) {
            return '-';
        }
        $c = Carbon::parse($tgl)->locale('id');
        return $c->translatedFormat($denganHari ? 'l, j F Y' : 'j M Y');
    }

    /** "2026-12" -> "Des"; "2026" -> "2026" */
    public static function labelGrafik(string $label): string
    {
        return strlen($label) === 7
            ? Carbon::createFromFormat('Y-m-d', $label . '-01')->locale('id')->translatedFormat('M')
            : $label;
    }
}
