<?php

namespace App\Repositories\Contracts;

use App\Models\Company;
use Illuminate\Pagination\LengthAwarePaginator;

interface CompanyRepositoryInterface
{
    public function findById(int $id): Company;

    public function listAll(int $perPage = 15): LengthAwarePaginator;

    /**
     * Creates the company and its associated CompanyCredit record in one transaction.
     */
    public function create(array $companyData, array $creditData): Company;

    public function update(Company $company, array $data): Company;

    public function updateCredit(Company $company, array $creditData): Company;
}
