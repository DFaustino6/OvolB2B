<?php

namespace App\Repositories\Contracts;

use App\Models\Customer;
use Illuminate\Pagination\LengthAwarePaginator;

interface CustomerRepositoryInterface
{
    public function findById(int $id): Customer;

    public function findByEmail(string $email): ?Customer;

    public function listAll(int $perPage = 15): LengthAwarePaginator;

    /**
     * Creates the customer and attaches them to the given company.
     */
    public function create(array $data, int $companyId): Customer;

    public function update(Customer $customer, array $data): Customer;

    public function delete(Customer $customer): void;
}
