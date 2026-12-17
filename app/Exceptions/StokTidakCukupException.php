<?php

namespace App\Exceptions;

use Exception;

class StokTidakCukupException extends Exception
{
    public function __construct(
        public readonly string $namaProduk,
        public readonly int $tersedia,
        public readonly int $diminta,
    ) {
        parent::__construct("Stok {$namaProduk} tidak cukup (tersedia {$tersedia}, diminta {$diminta}).");
    }
}
