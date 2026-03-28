<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name'     => 'Admin',
            'email'    => 'admin@ovol.com',
            'password' => Hash::make('password'),
            'role'     => 'admin',
        ]);

        User::create([
            'name'     => 'Customer One',
            'email'    => 'customer1@ovol.com',
            'password' => Hash::make('password'),
            'role'     => 'customer',
        ]);

        User::create([
            'name'     => 'Customer Two',
            'email'    => 'customer2@ovol.com',
            'password' => Hash::make('password'),
            'role'     => 'customer',
        ]);

        User::create([
            'name'     => 'Customer Three',
            'email'    => 'customer3@ovol.com',
            'password' => Hash::make('password'),
            'role'     => 'customer',
        ]);
    }
}