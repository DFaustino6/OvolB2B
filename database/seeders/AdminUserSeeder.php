<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        AdminUser::create([
            'first_name' => 'Admin',
            'last_name'  => 'OVOL',
            'username'   => 'admin',
            'email'      => 'admin@ovol.com',
            'password'   => bcrypt('password'),
        ]);
    }
}
