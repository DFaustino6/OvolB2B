<?php

namespace App\Actions\Order;

use App\Models\Customer;
use App\Models\Order;
use App\Models\PriceListItem;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Support\Facades\DB;

readonly class ReorderAction
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
    ) {}

    /**
     * Copy the items of an existing order into a new draft.
     *
     * Prices are re-evaluated against the customer's current group pricing,
     * so the new draft reflects current prices rather than historical ones.
     * Shipping address and VAT rate are carried over from the original order.
     */
    public function handle(Order $original, Customer $customer): Order
    {
        if ($original->customer_id !== $customer->id) {
            abort(403, 'Forbidden.');
        }

        $company = $customer->companies()->with('country')->first();
        $groupId = $company?->customer_group_id;

        return DB::transaction(function () use ($original, $customer, $groupId, $company) {
            $subtotal = 0;
            $lines    = [];

            foreach ($original->items as $item) {
                $product = Product::findOrFail($item->product_id);

                $priceItem = $groupId
                    ? PriceListItem::where('product_id', $product->entity_id)
                        ->where('customer_group_id', $groupId)
                        ->first()
                    : null;

                $price    = $priceItem ? $priceItem->price : $product->base_price;
                $rowTotal = $price * $item->quantity;
                $subtotal += $rowTotal;

                $lines[] = [
                    'product_id' => $product->entity_id,
                    'quantity'   => $item->quantity,
                    'price'      => $price,
                    'row_total'  => $rowTotal,
                ];
            }

            $vatRate   = (float) $original->vat_rate;
            $vatAmount = round($subtotal * $vatRate / 100, 2);
            $total     = round($subtotal + $vatAmount, 2);

            $order = $this->orderRepository->create([
                'customer_id'       => $customer->id,
                'subtotal'          => $subtotal,
                'vat_rate'          => $vatRate,
                'vat_amount'        => $vatAmount,
                'total'             => $total,
                'notes'             => $original->notes,
                'shipping_name'     => $original->shipping_name,
                'shipping_street'   => $original->shipping_street,
                'shipping_city'     => $original->shipping_city,
                'shipping_postcode' => $original->shipping_postcode,
                'shipping_country'  => $original->shipping_country,
            ]);

            $this->orderRepository->addItems($order, $lines);
            $this->orderRepository->recordStatusHistory($order->id, 'draft');

            return $order;
        });
    }
}
