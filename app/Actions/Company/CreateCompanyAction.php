<?php

namespace App\Actions\Company;

use App\Models\Company;
use App\Repositories\Contracts\CompanyRepositoryInterface;

readonly class CreateCompanyAction
{
    public function __construct(
        private CompanyRepositoryInterface $companyRepository,
    ) {}

    /**
     * Create a company and its credit record in one transaction.
     *
     * $companyData: name, nif, street, city, postcode, telephone, country_id, customer_group_id
     * $creditData:  credit_limit, balance, payment_days
     */
    public function handle(array $companyData, array $creditData): Company
    {
        return $this->companyRepository->create($companyData, $creditData);
    }
}
