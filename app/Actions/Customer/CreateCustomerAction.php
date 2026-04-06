<?php

namespace App\Actions\Customer;

use App\Data\CreateCustomerResult;
use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Support\Str;

readonly class CreateCustomerAction
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository,
    ) {}

    /**
     * Create a new customer, attach them to a company, and return
     * the customer alongside the generated plain-text password.
     * The password is only available at this moment — show it once in the response.
     */
    public function handle(array $data, int $companyId): CreateCustomerResult
    {
        $plainPassword = Str::password(12);

        $customer = $this->customerRepository->create(
            array_merge($data, ['password' => $plainPassword]),
            $companyId,
        );

        return new CreateCustomerResult(
            customer:      $customer,
            plainPassword: $plainPassword,
        );
    }
}
