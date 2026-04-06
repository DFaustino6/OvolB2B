<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(string $sku, int $available)
    {
        parent::__construct(
            "Insufficient stock for product {$sku}. Available: {$available}."
        );
    }
}
