<?php

namespace Tests\Unit\Actions;

use App\Actions\Order\SubmitOrderAction;
use App\Enums\OrderStatus;
use App\Exceptions\CreditLimitExceededException;
use App\Exceptions\InsufficientStockException;
use App\Models\Company;
use App\Models\CompanyCredit;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Database\Seeders\CountrySeeder;
use Database\Seeders\CustomerGroupSeeder;
use Database\Seeders\OrderStatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SubmitOrderActionTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Company $company;
    private CompanyCredit $credit;
    private Product $product;
    private SubmitOrderAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OrderStatusSeeder::class);
        $this->seed(CustomerGroupSeeder::class);
        $this->seed(CountrySeeder::class);

        Mail::fake();

        $group         = CustomerGroup::first();
        $this->company = Company::create(['name' => 'ACME', 'customer_group_id' => $group->id, 'status' => 'approved']);
        $this->credit  = CompanyCredit::create([
            'company_id'   => $this->company->id,
            'credit_limit' => 1000,
            'balance'      => 0,
            'payment_days' => 30,
        ]);

        $this->customer = Customer::create([
            'first_name' => 'Test',
            'last_name'  => 'User',
            'email'      => 'test@example.com',
            'password'   => 'password',
        ]);
        $this->company->customers()->attach($this->customer->id);

        $this->product = Product::create([
            'sku'         => 'SKU-001',
            'name'        => 'Widget',
            'base_price'  => 10.00,
            'qty'         => 50,
            'is_in_stock' => true,
        ]);

        $this->action = app(SubmitOrderAction::class);
    }

    public function test_submit_transitions_order_to_submitted(): void
    {
        $order = $this->makeDraftOrder(3);

        $result = $this->action->handle($order, $this->customer);

        $this->assertEquals(OrderStatus::Submitted, $result->status);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'submitted']);
    }

    public function test_submit_deducts_stock(): void
    {
        $order = $this->makeDraftOrder(5);

        $this->action->handle($order, $this->customer);

        $this->assertEquals(45, $this->product->fresh()->qty);
    }

    public function test_submit_records_status_history(): void
    {
        $order = $this->makeDraftOrder(1);

        $this->action->handle($order, $this->customer);

        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'status'   => 'submitted',
        ]);
    }

    public function test_submit_increments_credit_balance(): void
    {
        $order = $this->makeDraftOrder(10); // 10 × £10 subtotal + 23% VAT = £123 total

        $this->action->handle($order, $this->customer);

        $this->assertEquals(123.00, $this->credit->fresh()->balance);
    }

    public function test_throws_insufficient_stock_exception(): void
    {
        // qty=51 exceeds stock (50) but total=51×10×1.23=627 stays under credit limit (1000)
        $order = $this->makeDraftOrder(51);

        $this->expectException(InsufficientStockException::class);

        $this->action->handle($order, $this->customer);
    }

    public function test_insufficient_stock_does_not_deduct_any_stock(): void
    {
        $order = $this->makeDraftOrder(51);

        try {
            $this->action->handle($order, $this->customer);
        } catch (InsufficientStockException) {
        }

        $this->assertEquals(50, $this->product->fresh()->qty);
    }

    public function test_throws_credit_limit_exceeded_exception(): void
    {
        $this->credit->update(['balance' => 999]);
        $order = $this->makeDraftOrder(10); // total = 100, available = 1

        $this->expectException(CreditLimitExceededException::class);

        $this->action->handle($order, $this->customer);
    }

    public function test_throws_forbidden_when_wrong_customer(): void
    {
        $other = Customer::create([
            'first_name' => 'Other',
            'last_name'  => 'User',
            'email'      => 'other@example.com',
            'password'   => 'password',
        ]);

        $order = $this->makeDraftOrder(1);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        $this->action->handle($order, $other);
    }

    public function test_throws_422_when_order_is_not_draft(): void
    {
        $order = $this->makeDraftOrder(1);
        $order->update(['status' => OrderStatus::Submitted->value]);
        $order->refresh();

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        $this->action->handle($order, $this->customer);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function makeDraftOrder(int $quantity): Order
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'status'      => 'draft',
            'subtotal'    => $this->product->base_price * $quantity,
            'vat_rate'    => 23,
            'vat_amount'  => round($this->product->base_price * $quantity * 0.23, 2),
            'total'       => round($this->product->base_price * $quantity * 1.23, 2),
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $this->product->entity_id,
            'quantity'   => $quantity,
            'price'      => $this->product->base_price,
            'row_total'  => $this->product->base_price * $quantity,
        ]);

        return $order->load('items.product');
    }
}
