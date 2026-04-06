<?php

namespace App\Actions\Customer;

use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;

readonly class UpdateCustomerAction
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository,
    ) {}

    public function handle(Customer $customer, array $data): Customer
    {
        return $this->customerRepository->update($customer, $data);
    }
}
