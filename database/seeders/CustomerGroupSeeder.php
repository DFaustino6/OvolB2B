<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CustomerGroup;

class CustomerGroupSeeder extends Seeder
{
    public function run(): void
    {
        CustomerGroup::insert([
            ['code' => 'STANDARD'],
            ['code' => 'GOLD'],
        ]);
    }
}
