<?php

namespace App\Exceptions;

use RuntimeException;

class StokTidakCukupException extends RuntimeException
{
    public function __construct(string $namaBarang, float $stok, float $diminta)
    {
        parent::__construct("Stok {$namaBarang} tidak cukup. Tersedia {$stok}, diminta {$diminta}.");
    }
}
