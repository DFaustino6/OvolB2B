<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            CustomerGroupSeeder::class,
            CountrySeeder::class,
            CompanySeeder::class,
            CustomerSeeder::class,
            OrderStatusSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            PriceListItemSeeder::class,
        ]);
    }
}
