<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\PriceListItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private CustomerGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);

        $this->group    = CustomerGroup::create(['code' => 'STANDARD']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        Customer::create([
            'user_id'           => $this->customer->id,
            'customer_group_id' => $this->group->id,
            'credit_limit'      => 5000,
            'payment_days'      => 30,
        ]);
    }

    public function test_customer_can_list_products(): void
    {
        Product::create(['sku' => 'P001', 'name' => 'Product One', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);

        $this->actingAs($this->customer)->getJson('/api/v1/products')
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    public function test_customer_can_filter_products_by_name(): void
    {
        Product::create(['sku' => 'P001', 'name' => 'Resma A4', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);
        Product::create(['sku' => 'P002', 'name' => 'Envelope C4', 'base_price' => 3.00, 'qty' => 50, 'is_in_stock' => true]);

        $response = $this->actingAs($this->customer)->getJson('/api/v1/products?name=Resma');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Resma A4', $response->json('data.0.name'));
    }

    public function test_customer_sees_their_group_price(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Product One', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);
        PriceListItem::create(['product_id' => $product->entity_id, 'customer_group_id' => $this->group->id, 'price' => 4.00]);

        $this->actingAs($this->customer)->getJson("/api/v1/products/{$product->entity_id}")
             ->assertStatus(200)
             ->assertJsonFragment(['price' => '4.00']);
    }

    public function test_customer_sees_base_price_when_no_group_price(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Product One', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);

        $this->actingAs($this->customer)->getJson("/api/v1/products/{$product->entity_id}")
             ->assertStatus(200)
             ->assertJsonFragment(['price' => '5.00']);
    }

    public function test_admin_can_create_product(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/products', [
            'sku'        => 'NEW-001',
            'name'       => 'New Product',
            'base_price' => 9.99,
        ])->assertStatus(201);

        $this->assertDatabaseHas('products', ['sku' => 'NEW-001']);
    }

    public function test_customer_cannot_create_product(): void
    {
        $this->actingAs($this->customer)->postJson('/api/v1/products', [
            'sku'        => 'HACK-001',
            'name'       => 'Hack',
            'base_price' => 1.00,
        ])->assertStatus(403);
    }

    public function test_admin_cannot_create_product_with_duplicate_sku(): void
    {
        Product::create(['sku' => 'P001', 'name' => 'Existing', 'base_price' => 5.00, 'qty' => 0, 'is_in_stock' => false]);

        $this->actingAs($this->admin)->postJson('/api/v1/products', [
            'sku'        => 'P001',
            'name'       => 'Duplicate',
            'base_price' => 5.00,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['sku']);
    }

    public function test_admin_can_update_product(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Old Name', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);

        $this->actingAs($this->admin)->patchJson("/api/v1/products/{$product->entity_id}", [
            'name' => 'New Name',
        ])->assertStatus(200)
          ->assertJsonFragment(['name' => 'New Name']);
    }

    public function test_cache_is_invalidated_on_product_update(): void
    {
        $product = Product::create(['sku' => 'P001', 'name' => 'Old Name', 'base_price' => 5.00, 'qty' => 100, 'is_in_stock' => true]);
        Cache::tags('products')->put('products:test', 'cached', 300);

        $this->actingAs($this->admin)->patchJson("/api/v1/products/{$product->entity_id}", ['name' => 'New Name']);

        $this->assertNull(Cache::tags('products')->get('products:test'));
    }
}
