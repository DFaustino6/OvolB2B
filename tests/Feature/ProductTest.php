<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Company;
use App\Models\CompanyCredit;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\PriceListItem;
use App\Models\Product;
use Database\Seeders\CountrySeeder;
use Database\Seeders\CustomerGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;
    private Customer $customer;
    private CustomerGroup $group;
    private string $customerToken;
    private string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CustomerGroupSeeder::class);
        $this->seed(CountrySeeder::class);

        $this->group = CustomerGroup::first();

        $company = Company::create([
            'name'              => 'Test Company',
            'customer_group_id' => $this->group->id,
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

        $this->customerToken = $this->customer->createToken('api-token')->plainTextToken;
        $this->adminToken    = $this->admin->createToken('admin-token')->plainTextToken;
    }

    public function test_customer_can_list_products(): void
    {
        Product::create(['sku' => 'P001', 'name' => 'Product One', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->getJson('/api/v1/products')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    public function test_customer_can_filter_products_by_name(): void
    {
        Product::create(['sku' => 'P001', 'name' => 'Resma A4',    'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);
        Product::create(['sku' => 'P002', 'name' => 'Envelope C4', 'base_price' => 3.00, 'qty' => 50,  'is_in_stock' => true]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                         ->getJson('/api/v1/products?search=Resma');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Resma A4', $response->json('data.0.name'));
    }

    public function test_customer_can_filter_products_by_stock(): void
    {
        Product::create(['sku' => 'P001', 'name' => 'In Stock',  'base_price' => 5.00, 'qty' => 10, 'is_in_stock' => true]);
        Product::create(['sku' => 'P002', 'name' => 'No Stock',  'base_price' => 3.00, 'qty' => 0,  'is_in_stock' => false]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                         ->getJson('/api/v1/products?in_stock=true');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('In Stock', $response->json('data.0.name'));
    }

    public function test_customer_sees_group_price(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Product One', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);
        PriceListItem::create(['product_id' => $product->entity_id, 'customer_group_id' => $this->group->id, 'price' => 4.00]);

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->getJson("/api/v1/products/{$product->entity_id}")
             ->assertStatus(200)
             ->assertJsonFragment(['price' => '4.00']);
    }

    public function test_customer_sees_base_price_when_no_group_price(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Product One', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->getJson("/api/v1/products/{$product->entity_id}")
             ->assertStatus(200)
             ->assertJsonFragment(['price' => '5.00']);
    }

    public function test_admin_can_create_product(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->postJson('/api/v1/admin/products', [
                 'sku'        => 'NEW-001',
                 'name'       => 'New Product',
                 'base_price' => 9.99,
             ])->assertStatus(201);

        $this->assertDatabaseHas('products', ['sku' => 'NEW-001']);
    }

    public function test_customer_cannot_create_product(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->postJson('/api/v1/products', [
                 'sku'        => 'HACK-001',
                 'name'       => 'Hack',
                 'base_price' => 1.00,
             ])->assertStatus(405); // route does not exist for customers
    }

    public function test_admin_cannot_create_product_with_duplicate_sku(): void
    {
        Product::create(['sku' => 'P001', 'name' => 'Existing', 'base_price' => 5.00, 'qty' => 0, 'is_in_stock' => false]);

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->postJson('/api/v1/admin/products', [
                 'sku'        => 'P001',
                 'name'       => 'Duplicate',
                 'base_price' => 5.00,
             ])->assertStatus(422)
               ->assertJsonValidationErrors(['sku']);
    }

    public function test_admin_can_update_product(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Old Name', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->patchJson("/api/v1/admin/products/{$product->entity_id}", [
                 'name' => 'New Name',
             ])->assertStatus(200)
               ->assertJsonFragment(['name' => 'New Name']);
    }

    public function test_cache_is_invalidated_on_product_update(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Old Name', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);
        Cache::tags('products')->put('products:test', 'cached', 300);

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->patchJson("/api/v1/admin/products/{$product->entity_id}", ['name' => 'New Name']);

        $this->assertNull(Cache::tags('products')->get('products:test'));
    }
}
