<?php

namespace App\Repositories;

use App\Models\Company;
use App\Models\CompanyCredit;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class EloquentCompanyRepository implements CompanyRepositoryInterface
{
    public function findById(int $id): Company
    {
        return Company::with('group', 'country', 'credit', 'customers')
            ->findOrFail($id);
    }

    public function listAll(int $perPage = 15): LengthAwarePaginator
    {
        return Company::with('group', 'country', 'credit')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $companyData, array $creditData): Company
    {
        return DB::transaction(function () use ($companyData, $creditData) {
            $company = Company::create($companyData);

            CompanyCredit::create(array_merge($creditData, [
                'company_id' => $company->id,
            ]));

            return $company->load('group', 'country', 'credit');
        });
    }

    public function update(Company $company, array $data): Company
    {
        $company->update($data);

        return $company->fresh('group', 'country', 'credit');
    }

    public function updateCredit(Company $company, array $creditData): Company
    {
        $company->credit->update($creditData);

        return $company->fresh('group', 'country', 'credit');
    }
}
