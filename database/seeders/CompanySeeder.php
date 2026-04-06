<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyCredit;
use App\Models\Country;
use App\Models\CustomerGroup;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $pt       = Country::where('iso_code', 'PT')->first();
        $standard = CustomerGroup::where('code', 'STANDARD')->first();
        $gold     = CustomerGroup::where('code', 'GOLD')->first();

        $companies = [
            [
                'company' => [
                    'name'              => 'Gráfica Silva Lda',
                    'nif'               => '500123456',
                    'street'            => 'Rua da Imprensa, 10',
                    'city'              => 'Lisboa',
                    'postcode'          => '1000-001',
                    'telephone'         => '+351 210 000 001',
                    'country_id'        => $pt->id,
                    'customer_group_id' => $standard->id,
                    'status'            => 'approved',
                ],
                'credit' => ['credit_limit' => 5000, 'balance' => 0, 'payment_days' => 30],
            ],
            [
                'company' => [
                    'name'              => 'Papelaria Dourada SA',
                    'nif'               => '500234567',
                    'street'            => 'Avenida Central, 45',
                    'city'              => 'Porto',
                    'postcode'          => '4000-100',
                    'telephone'         => '+351 220 000 002',
                    'country_id'        => $pt->id,
                    'customer_group_id' => $gold->id,
                    'status'            => 'approved',
                ],
                'credit' => ['credit_limit' => 15000, 'balance' => 0, 'payment_days' => 60],
            ],
            [
                'company' => [
                    'name'              => 'Escritórios Modernos Lda',
                    'nif'               => '500345678',
                    'street'            => 'Rua do Comércio, 22',
                    'city'              => 'Braga',
                    'postcode'          => '4710-200',
                    'telephone'         => '+351 253 000 003',
                    'country_id'        => $pt->id,
                    'customer_group_id' => $standard->id,
                    'status'            => 'pending',
                ],
                'credit' => ['credit_limit' => 5000, 'balance' => 0, 'payment_days' => 30],
            ],
        ];

        foreach ($companies as $data) {
            $company = Company::create($data['company']);
            CompanyCredit::create(array_merge($data['credit'], ['company_id' => $company->id]));
        }
    }
}
