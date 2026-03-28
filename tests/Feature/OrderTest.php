<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customerUser;
    private Customer $customer;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed order statuses
        $statuses = [
            ['status' => 'draft',     'label' => 'Rascunho'],
            ['status' => 'submitted', 'label' => 'Submetida'],
            ['status' => 'approved',  'label' => 'Aprovada'],
            ['status' => 'preparing', 'label' => 'Em Preparação'],
            ['status' => 'shipped',   'label' => 'Expedida'],
            ['status' => 'cancelled', 'label' => 'Cancelada'],
        ];
        foreach ($statuses as $s) {
            OrderStatus::create($s);
        }

        $this->admin = User::factory()->create(['role' => 'admin']);

        $group              = CustomerGroup::create(['code' => 'STANDARD']);
        $this->customerUser = User::factory()->create(['role' => 'customer']);
        $this->customer     = Customer::create([
            'user_id'           => $this->customerUser->id,
            'customer_group_id' => $group->id,
            'credit_limit'      => 5000,
            'payment_days'      => 30,
        ]);

        $this->product = Product::create([
            'sku'         => 'P001',
            'name'        => 'Test Product',
            'base_price'  => 5.00,
            'qty'         => 100,
            'is_in_stock' => true,
        ]);
    }

    public function test_customer_can_create_draft_order(): void
    {
        $response = $this->actingAs($this->customerUser)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 2]],
        ]);

        $response->assertStatus(201)
                 ->assertJsonFragment(['status' => 'draft'])
                 ->assertJsonFragment(['quantity' => 2]);

        $this->assertDatabaseHas('orders', ['customer_id' => $this->customer->id, 'status' => 'draft']);
    }

    public function test_draft_order_does_not_deduct_stock(): void
    {
        $this->actingAs($this->customerUser)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 5]],
        ]);

        $this->assertEquals(100, $this->product->fresh()->qty);
    }

    public function test_customer_can_submit_order_and_stock_is_deducted(): void
    {
        $order = $this->actingAs($this->customerUser)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 5]],
        ])->json('data.id');

        Redis::shouldReceive('publish')->andReturn(1);

        $this->actingAs($this->customerUser)->postJson("/api/v1/orders/{$order}/submit")
             ->assertStatus(200)
             ->assertJsonFragment(['status' => 'submitted']);

        $this->assertEquals(95, $this->product->fresh()->qty);
    }

    public function test_submit_fails_with_insufficient_stock(): void
    {
        $order = $this->actingAs($this->customerUser)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 999]],
        ])->json('data.id');

        $this->actingAs($this->customerUser)->postJson("/api/v1/orders/{$order}/submit")
             ->assertStatus(422)
             ->assertJsonFragment(['message' => "Insufficient stock for product P001. Available: 100."]);
    }

    public function test_admin_can_approve_submitted_order(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $order = $this->createSubmittedOrder();

        $this->actingAs($this->admin)->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'approved',
        ])->assertStatus(200)
          ->assertJsonFragment(['status' => 'approved']);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $order = $this->createSubmittedOrder();

        $this->actingAs($this->admin)->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'shipped',
        ])->assertStatus(422);
    }

    public function test_cancel_restores_stock(): void
    {
        Redis::shouldReceive('publish')->andReturn(1);

        $order = $this->createSubmittedOrder();

        $this->assertEquals(95, $this->product->fresh()->qty);

        $this->actingAs($this->admin)->patchJson("/api/v1/orders/{$order->id}/status", [
            'status' => 'cancelled',
        ])->assertStatus(200);

        $this->assertEquals(100, $this->product->fresh()->qty);
    }

    public function test_customer_can_only_see_own_orders(): void
    {
        $otherUser     = User::factory()->create(['role' => 'customer']);
        $group         = CustomerGroup::first();
        $otherCustomer = Customer::create([
            'user_id'           => $otherUser->id,
            'customer_group_id' => $group->id,
            'credit_limit'      => 1000,
            'payment_days'      => 30,
        ]);

        Order::create(['customer_id' => $otherCustomer->id, 'status' => 'draft', 'total' => 10]);

        $this->actingAs($this->customerUser)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 1]],
        ]);

        $response = $this->actingAs($this->customerUser)->getJson('/api/v1/orders');
        $this->assertCount(1, $response->json('data'));
    }

    public function test_customer_cannot_access_another_customers_order(): void
    {
        $otherUser     = User::factory()->create(['role' => 'customer']);
        $group         = CustomerGroup::first();
        $otherCustomer = Customer::create([
            'user_id'           => $otherUser->id,
            'customer_group_id' => $group->id,
            'credit_limit'      => 1000,
            'payment_days'      => 30,
        ]);
        $order = Order::create(['customer_id' => $otherCustomer->id, 'status' => 'draft', 'total' => 10]);

        $this->actingAs($this->customerUser)->getJson("/api/v1/orders/{$order->id}")
             ->assertStatus(403);
    }

    public function test_admin_cannot_create_order(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 1]],
        ])->assertStatus(403);
    }

    public function test_admin_cannot_submit_order(): void
    {
        $order = Order::create(['customer_id' => $this->customer->id, 'status' => 'draft', 'total' => 10]);

        $this->actingAs($this->admin)->postJson("/api/v1/orders/{$order->id}/submit")
             ->assertStatus(403);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function createSubmittedOrder(): Order
    {
        $orderId = $this->actingAs($this->customerUser)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->entity_id, 'quantity' => 5]],
        ])->json('data.id');

        $this->actingAs($this->customerUser)->postJson("/api/v1/orders/{$orderId}/submit");

        return Order::find($orderId);
    }
}
