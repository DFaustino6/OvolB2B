<?php

namespace App\Actions\Company;

use App\Models\Company;
use App\Repositories\Contracts\CompanyRepositoryInterface;

readonly class UpdateCompanyAction
{
    public function __construct(
        private CompanyRepositoryInterface $companyRepository,
    ) {}

    /**
     * Update company profile and optionally its credit conditions.
     * Credit fields (credit_limit, payment_days) are handled separately
     * so an admin can update just the address without touching credit.
     */
    public function handle(Company $company, array $data): Company
    {
        $creditFields = array_filter([
            'credit_limit' => $data['credit_limit'] ?? null,
            'payment_days' => $data['payment_days'] ?? null,
        ], fn($v) => $v !== null);

        $companyFields = array_diff_key($data, array_flip(['credit_limit', 'payment_days']));

        if (! empty($companyFields)) {
            $company = $this->companyRepository->update($company, $companyFields);
        }

        if (! empty($creditFields)) {
            $company = $this->companyRepository->updateCredit($company, $creditFields);
        }

        return $company;
    }
}
