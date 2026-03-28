<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;
use App\Models\User;
use App\Models\CustomerGroup;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $standard = CustomerGroup::where('code', 'STANDARD')->first();
        $gold     = CustomerGroup::where('code', 'GOLD')->first();

        $customers = [
            ['email' => 'customer1@ovol.com', 'group' => $standard, 'credit_limit' => 5000,  'payment_days' => 30],
            ['email' => 'customer2@ovol.com', 'group' => $gold,     'credit_limit' => 15000, 'payment_days' => 60],
            ['email' => 'customer3@ovol.com', 'group' => $standard, 'credit_limit' => 5000,  'payment_days' => 30],
        ];

        foreach ($customers as $data) {
            $user = User::where('email', $data['email'])->first();

            Customer::create([
                'user_id'           => $user->id,
                'customer_group_id' => $data['group']->id,
                'credit_limit'      => $data['credit_limit'],
                'payment_days'      => $data['payment_days'],
            ]);
        }
    }
}
