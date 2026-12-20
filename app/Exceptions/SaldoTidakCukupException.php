<?php

namespace App\Exceptions;

use Exception;

class SaldoTidakCukupException extends Exception
{
    public function __construct(
        public readonly string $namaDompet,
        public readonly float $tersedia,
        public readonly float $diminta,
    ) {
        parent::__construct(sprintf(
            'Saldo dompet %s tidak cukup (tersedia Rp %s, dibutuhkan Rp %s).',
            $namaDompet,
            number_format($tersedia, 0, ',', '.'),
            number_format($diminta, 0, ',', '.'),
        ));
    }
}
