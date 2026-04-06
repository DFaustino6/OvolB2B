<?php

namespace App\Data;

use App\Models\Customer;

/**
 * Returned by CreateCustomerAction.
 * Carries both the persisted Customer and the plain-text password,
 * which is only available at creation time and must be shown once in the API response.
 */
readonly class CreateCustomerResult
{
    public function __construct(
        public Customer $customer,
        public string   $plainPassword,
    ) {}
}
