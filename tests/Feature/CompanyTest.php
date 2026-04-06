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

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;
    private Customer $customer;
    private Company $company;
    private string $adminToken;
    private string $customerToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomerGroupSeeder::class);
        $this->seed(CountrySeeder::class);

        $group         = CustomerGroup::first();
        $this->company = Company::create([
            'name'              => 'ACME Corp',
            'nif'               => 'PT123456789',
            'customer_group_id' => $group->id,
        ]);
        CompanyCredit::create([
            'company_id'   => $this->company->id,
            'credit_limit' => 5000,
            'balance'      => 0,
            'payment_days' => 30,
        ]);

        $this->admin = AdminUser::create([
            'first_name' => 'Admin',
            'last_name'  => 'User',
            'username'   => 'admin',
            'email'      => 'admin@test.com',
            'password'   => 'password',
        ]);

        $this->customer = Customer::create([
            'first_name' => 'Test',
            'last_name'  => 'Customer',
            'email'      => 'customer@test.com',
            'password'   => 'password',
        ]);

        $this->adminToken    = $this->admin->createToken('admin')->plainTextToken;
        $this->customerToken = $this->customer->createToken('api')->plainTextToken;
    }

    // ── Index ─────────────────────────────────────────────────────────────────

    public function test_admin_can_list_companies(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->getJson('/api/v1/admin/companies')
             ->assertOk()
             ->assertJsonStructure(['data' => [['id', 'name']]]);
    }

    public function test_customer_cannot_list_companies(): void
    {
        $this->withToken($this->customerToken)
             ->getJson('/api/v1/admin/companies')
             ->assertUnauthorized();
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    public function test_admin_can_view_company(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->getJson("/api/v1/admin/companies/{$this->company->id}")
             ->assertOk()
             ->assertJsonFragment(['name' => 'ACME Corp']);
    }

    // ── Store ─────────────────────────────────────────────────────────────────

    public function test_admin_can_create_company(): void
    {
        $group = CustomerGroup::first();

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->postJson('/api/v1/admin/companies', [
                 'name'              => 'New Company',
                 'customer_group_id' => $group->id,
                 'credit_limit'      => 2000,
                 'payment_days'      => 30,
             ])
             ->assertCreated()
             ->assertJsonFragment(['name' => 'New Company']);

        $this->assertDatabaseHas('companies', ['name' => 'New Company']);
    }

    public function test_store_requires_name_and_group(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->postJson('/api/v1/admin/companies', [])
             ->assertUnprocessable()
             ->assertJsonValidationErrors(['name', 'customer_group_id', 'credit_limit', 'payment_days']);
    }

    public function test_nif_must_be_unique(): void
    {
        $group = CustomerGroup::first();

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->postJson('/api/v1/admin/companies', [
                 'name'              => 'Duplicate NIF Co',
                 'nif'               => 'PT123456789', // already used by $this->company
                 'customer_group_id' => $group->id,
                 'credit_limit'      => 1000,
                 'payment_days'      => 30,
             ])
             ->assertUnprocessable()
             ->assertJsonValidationErrors(['nif']);
    }

    // ── Update ────────────────────────────────────────────────────────────────

    public function test_admin_can_update_company(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->patchJson("/api/v1/admin/companies/{$this->company->id}", [
                 'name' => 'ACME Updated',
             ])
             ->assertOk()
             ->assertJsonFragment(['name' => 'ACME Updated']);
    }

    public function test_update_nif_unique_ignores_own_record(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->patchJson("/api/v1/admin/companies/{$this->company->id}", [
                 'nif' => 'PT123456789', // same NIF — should be allowed
             ])
             ->assertOk();
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function test_admin_can_delete_company(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->deleteJson("/api/v1/admin/companies/{$this->company->id}")
             ->assertNoContent();

        $this->assertSoftDeleted('companies', ['id' => $this->company->id]);
    }

    public function test_customer_cannot_delete_company(): void
    {
        $this->withToken($this->customerToken)
             ->deleteJson("/api/v1/admin/companies/{$this->company->id}")
             ->assertUnauthorized();
    }
}
