<?php

namespace App\Repositories;

use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function findById(int $id): Customer
    {
        return Customer::with('companies.credit', 'companies.group', 'companies.country')
            ->findOrFail($id);
    }

    public function findByEmail(string $email): ?Customer
    {
        return Customer::where('email', $email)->first();
    }

    public function listAll(int $perPage = 15): LengthAwarePaginator
    {
        return Customer::with('companies.group')
            ->orderBy('last_name')
            ->paginate($perPage);
    }

    public function create(array $data, int $companyId): Customer
    {
        $customer = Customer::create($data);
        $customer->companies()->attach($companyId);

        return $customer->load('companies.credit', 'companies.group');
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer->fresh('companies.credit', 'companies.group');
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }
}
