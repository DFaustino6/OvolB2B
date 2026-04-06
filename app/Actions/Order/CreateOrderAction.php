<?php

namespace App\Actions\Order;

use App\Data\OrderData;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PriceListItem;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Support\Facades\DB;

readonly class CreateOrderAction
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
    ) {}

    /**
     * Create a draft order for the given customer.
     *
     * Resolves group pricing for each item (falls back to base_price),
     * computes subtotal → VAT → total, and snapshots the shipping address
     * (falls back to the customer's company address when not provided).
     */
    public function handle(Customer $customer, OrderData $data): Order
    {
        $company = $customer->companies()->with('country')->first();
        $groupId = $company?->customer_group_id;

        return DB::transaction(function () use ($customer, $data, $groupId, $company) {
            $subtotal = 0;
            $lines    = [];

            foreach ($data->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                $priceItem = $groupId
                    ? PriceListItem::where('product_id', $product->entity_id)
                        ->where('customer_group_id', $groupId)
                        ->first()
                    : null;

                $price    = $priceItem ? $priceItem->price : $product->base_price;
                $rowTotal = $price * $item['quantity'];
                $subtotal += $rowTotal;

                $lines[] = [
                    'product_id' => $product->entity_id,
                    'quantity'   => $item['quantity'],
                    'price'      => $price,
                    'row_total'  => $rowTotal,
                ];
            }

            $vatAmount = round($subtotal * $data->vat_rate / 100, 2);
            $total     = round($subtotal + $vatAmount, 2);

            $order = $this->orderRepository->create([
                'customer_id'       => $customer->id,
                'subtotal'          => $subtotal,
                'vat_rate'          => $data->vat_rate,
                'vat_amount'        => $vatAmount,
                'total'             => $total,
                'notes'             => $data->notes,
                'shipping_name'     => $data->shipping_name     ?? $company?->name,
                'shipping_street'   => $data->shipping_street   ?? $company?->street,
                'shipping_city'     => $data->shipping_city     ?? $company?->city,
                'shipping_postcode' => $data->shipping_postcode ?? $company?->postcode,
                'shipping_country'  => $data->shipping_country  ?? $company?->country?->name,
            ]);

            $this->orderRepository->addItems($order, $lines);
            $this->orderRepository->recordStatusHistory($order->id, 'draft');

            return $order;
        });
    }
}
