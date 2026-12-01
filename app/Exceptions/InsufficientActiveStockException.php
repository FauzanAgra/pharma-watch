<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientActiveStockException extends RuntimeException
{
    public function __construct(
        public readonly int $requestedQty,
        public readonly int $availableQty,
        ?string $message = null,
    ) {
        parent::__construct(
            $message ?? sprintf(
                'Stok aktif layak pakai tidak mencukupi. Diminta %d unit, tersedia %d unit (batch kadaluarsa terkunci otomatis).',
                $requestedQty,
                $availableQty,
            ),
        );
    }
}
