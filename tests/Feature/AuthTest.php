<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Company;
use App\Models\CompanyCredit;
use App\Models\Customer;
use App\Models\CustomerGroup;
use Database\Seeders\CountrySeeder;
use Database\Seeders\CustomerGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomerGroupSeeder::class);
        $this->seed(CountrySeeder::class);

        $group   = CustomerGroup::first();
        $company = Company::create([
            'name'              => 'Test Company',
            'customer_group_id' => $group->id,
            'status'            => 'approved',
        ]);
        CompanyCredit::create([
            'company_id'   => $company->id,
            'credit_limit' => 5000,
            'balance'      => 0,
            'payment_days' => 30,
        ]);

        $this->customer = Customer::create([
            'first_name' => 'Test',
            'last_name'  => 'Customer',
            'email'      => 'customer@test.com',
            'password'   => 'password',
        ]);
        $company->customers()->attach($this->customer->id);

        $this->admin = AdminUser::create([
            'first_name' => 'Admin',
            'last_name'  => 'User',
            'username'   => 'admin',
            'email'      => 'admin@test.com',
            'password'   => 'password',
        ]);
    }

    public function test_customer_can_login(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email'    => 'customer@test.com',
            'password' => 'password',
        ])->assertStatus(200)
          ->assertJsonStructure(['token', 'data']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email'    => 'customer@test.com',
            'password' => 'wrongpassword',
        ])->assertStatus(401);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/v1/auth/login', [])
             ->assertStatus(422)
             ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_authenticated_customer_can_get_profile(): void
    {
        $token = $this->customer->createToken('api-token')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer ' . $token])
             ->getJson('/api/v1/me')
             ->assertStatus(200)
             ->assertJsonFragment(['email' => 'customer@test.com']);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
    }

    public function test_customer_can_logout(): void
    {
        $token = $this->customer->createToken('api-token')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer ' . $token])
             ->postJson('/api/v1/auth/logout')
             ->assertStatus(200);
    }

    public function test_admin_can_login(): void
    {
        $this->postJson('/api/v1/admin/auth/login', [
            'username' => 'admin',
            'password' => 'password',
        ])->assertStatus(200)
          ->assertJsonStructure(['token', 'data']);
    }

    public function test_admin_login_fails_with_wrong_password(): void
    {
        $this->postJson('/api/v1/admin/auth/login', [
            'username' => 'admin',
            'password' => 'wrong',
        ])->assertStatus(401);
    }

    public function test_admin_can_get_profile(): void
    {
        $token = $this->admin->createToken('admin-token')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer ' . $token])
             ->getJson('/api/v1/admin/me')
             ->assertStatus(200)
             ->assertJsonFragment(['username' => 'admin']);
    }
}
