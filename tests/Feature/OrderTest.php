<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Company;
use App\Models\CompanyCredit;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use Database\Seeders\CountrySeeder;
use Database\Seeders\CustomerGroupSeeder;
use Database\Seeders\OrderStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;
    private Customer $customer;
    private Customer $otherCustomer;
    private Product $product;
    private string $customerToken;
    private string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OrderStatusSeeder::class);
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

        $otherCompany = Company::create([
            'name'              => 'Other Company',
            'customer_group_id' => $group->id,
            'status'            => 'approved',
        ]);
        CompanyCredit::create([
            'company_id'   => $otherCompany->id,
            'credit_limit' => 1000,
            'balance'      => 0,
            'payment_days' => 30,
        ]);

        $this->otherCustomer = Customer::create([
            'first_name' => 'Other',
            'last_name'  => 'Customer',
            'email'      => 'other@test.com',
            'password'   => 'password',
        ]);
        $otherCompany->customers()->attach($this->otherCustomer->id);

        $this->admin = AdminUser::create([
            'first_name' => 'Admin',
            'last_name'  => 'User',
            'username'   => 'admin',
            'email'      => 'admin@test.com',
            'password'   => 'password',
        ]);

        $this->product = Product::create([
            'sku'         => 'P001',
            'name'        => 'Test Product',
            'base_price'  => 5.00,
            'qty'         => 100,
            'is_in_stock' => true,
        ]);

        $this->customerToken = $this->customer->createToken('api-token')->plainTextToken;
        $this->adminToken    = $this->admin->createToken('admin-token')->plainTextToken;
    }

    public function test_customer_can_create_draft_order(): void
    {
        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                         ->postJson('/api/v1/orders', [
                             'items' => [['product_id' => $this->product->entity_id, 'quantity' => 2]],
                         ]);

        $response->assertStatus(201)
                 ->assertJsonFragment(['status' => 'draft']);

        $this->assertDatabaseHas('orders', [
            'customer_id' => $this->customer->id,
            'status'      => 'draft',
        ]);
    }

    public function test_draft_order_does_not_deduct_stock(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->postJson('/api/v1/orders', [
                 'items' => [['product_id' => $this->product->entity_id, 'quantity' => 5]],
             ]);

        $this->assertEquals(100, $this->product->fresh()->qty);
    }

    public function test_customer_can_submit_order_and_stock_is_deducted(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $orderId = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                        ->postJson('/api/v1/orders', [
                            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 5]],
                        ])->json('data.id');

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->postJson("/api/v1/orders/{$orderId}/submit")
             ->assertStatus(200)
             ->assertJsonFragment(['status' => 'submitted']);

        $this->assertEquals(95, $this->product->fresh()->qty);
    }

    public function test_submit_fails_with_insufficient_stock(): void
    {
        $orderId = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                        ->postJson('/api/v1/orders', [
                            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 999]],
                        ])->json('data.id');

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->postJson("/api/v1/orders/{$orderId}/submit")
             ->assertStatus(422);
    }

    public function test_submit_fails_when_credit_exceeded(): void
    {
        // Set balance to nearly the limit
        $company = $this->customer->company();
        $company->credit()->update(['balance' => 4999]);

        $orderId = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                        ->postJson('/api/v1/orders', [
                            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 10]],
                        ])->json('data.id');

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->postJson("/api/v1/orders/{$orderId}/submit")
             ->assertStatus(422);
    }

    public function test_admin_can_approve_submitted_order(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $order = $this->createSubmittedOrder();

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'approved'])
             ->assertStatus(200)
             ->assertJsonFragment(['status' => 'approved']);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $order = $this->createSubmittedOrder();

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'shipped'])
             ->assertStatus(422);
    }

    public function test_cancel_restores_stock_and_credit(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $order = $this->createSubmittedOrder();

        $this->assertEquals(95, $this->product->fresh()->qty);

        $credit = $this->customer->company()->credit;
        $this->assertEquals(30.75, $credit->fresh()->balance); // 5 × £5 subtotal + 23% VAT = £30.75

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->adminToken])
             ->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
             ->assertStatus(200);

        $this->assertEquals(100, $this->product->fresh()->qty);
        $this->assertEquals(0, $credit->fresh()->balance);
    }

    public function test_customer_can_only_see_own_orders(): void
    {
        // Create order for other customer
        Order::create(['customer_id' => $this->otherCustomer->id, 'status' => 'draft', 'total' => 10]);

        // Create order for this customer
        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->postJson('/api/v1/orders', [
                 'items' => [['product_id' => $this->product->entity_id, 'quantity' => 1]],
             ]);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                         ->getJson('/api/v1/orders');

        $this->assertCount(1, $response->json('data'));
    }

    public function test_customer_cannot_access_another_customers_order(): void
    {
        $order = Order::create([
            'customer_id' => $this->otherCustomer->id,
            'status'      => 'draft',
            'total'       => 10,
        ]);

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->getJson("/api/v1/orders/{$order->id}")
             ->assertStatus(403);
    }

    public function test_customer_can_cancel_own_draft_order(): void
    {
        $orderId = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                        ->postJson('/api/v1/orders', [
                            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 2]],
                        ])->json('data.id');

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->deleteJson("/api/v1/orders/{$orderId}")
             ->assertNoContent();

        $this->assertSoftDeleted('orders', ['id' => $orderId]);
        $this->assertEquals(100, $this->product->fresh()->qty); // stock unchanged
    }

    public function test_customer_cannot_cancel_submitted_order(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $order = $this->createSubmittedOrder();

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->deleteJson("/api/v1/orders/{$order->id}")
             ->assertUnprocessable();
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        // Create the order directly to avoid any auth state from a prior HTTP call in this test
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'status'      => 'draft',
            'subtotal'    => 5,
            'vat_rate'    => 23,
            'vat_amount'  => 1.15,
            'total'       => 6.15,
        ]);

        $otherToken = $this->otherCustomer->createToken('other-token')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer ' . $otherToken])
             ->deleteJson("/api/v1/orders/{$order->id}")
             ->assertForbidden();
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function createSubmittedOrder(): Order
    {
        $orderId = $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
                        ->postJson('/api/v1/orders', [
                            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 5]],
                        ])->json('data.id');

        $this->withHeaders(['Authorization' => 'Bearer ' . $this->customerToken])
             ->postJson("/api/v1/orders/{$orderId}/submit");

        return Order::find($orderId);
    }
}
