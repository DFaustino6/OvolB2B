<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyRole;
use App\Models\CompanyRolePermission;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $silva    = Company::where('name', 'Gráfica Silva Lda')->first();
        $dourada  = Company::where('name', 'Papelaria Dourada SA')->first();
        $modernos = Company::where('name', 'Escritórios Modernos Lda')->first();

        $customers = [
            [
                'customer' => [
                    'first_name' => 'João',
                    'last_name'  => 'Silva',
                    'email'      => 'customer1@ovol.com',
                    'password'   => bcrypt('password'),
                ],
                'company' => $silva,
            ],
            [
                'customer' => [
                    'first_name' => 'Maria',
                    'last_name'  => 'Dourada',
                    'email'      => 'customer2@ovol.com',
                    'password'   => bcrypt('password'),
                ],
                'company' => $dourada,
            ],
            [
                'customer' => [
                    'first_name' => 'Carlos',
                    'last_name'  => 'Moderno',
                    'email'      => 'customer3@ovol.com',
                    'password'   => bcrypt('password'),
                ],
                'company' => $modernos,
            ],
        ];

        foreach ($customers as $data) {
            $customer = Customer::create($data['customer']);
            $customer->companies()->attach($data['company']->id);
            // Set this customer as company admin
            $data['company']->update(['admin_customer_id' => $customer->id]);
        }

        // ── Demo restricted member (Gráfica Silva) ────────────────────────
        // Role with order permissions only — no company.users, no admin access
        $role = CompanyRole::create([
            'company_id' => $silva->id,
            'name'       => 'Operador de Encomendas',
        ]);

        foreach (['orders.view', 'orders.create', 'orders.submit', 'orders.cancel'] as $perm) {
            CompanyRolePermission::create(['role_id' => $role->id, 'permission' => $perm]);
        }

        $member = Customer::create([
            'first_name' => 'Ana',
            'last_name'  => 'Operadora',
            'email'      => 'member1@ovol.com',
            'password'   => bcrypt('password'),
        ]);
        $silva->customers()->attach($member->id);
        $member->companyRoles()->attach($role->id);
    }
}
