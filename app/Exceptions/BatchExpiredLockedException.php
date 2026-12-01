<?php

namespace App\Exceptions;

use RuntimeException;

class BatchExpiredLockedException extends RuntimeException
{
    public function __construct(string $batchNumber)
    {
        parent::__construct(
            sprintf('Batch %s sudah kadaluarsa dan terkunci otomatis dari pengeluaran FEFO.', $batchNumber),
        );
    }
}
