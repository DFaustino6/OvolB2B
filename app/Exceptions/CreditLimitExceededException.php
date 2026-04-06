<?php

namespace App\Exceptions;

use RuntimeException;

class CreditLimitExceededException extends RuntimeException
{
    public function __construct(float $orderTotal, float $available)
    {
        parent::__construct(
            "Order total of {$orderTotal} exceeds available credit of {$available}."
        );
    }
}
