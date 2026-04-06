<?php

namespace App\Actions\Order;

use App\Enums\OrderStatus;
use App\Exceptions\CreditLimitExceededException;
use App\Exceptions\InsufficientStockException;
use App\Mail\OrderSubmittedMail;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

readonly class SubmitOrderAction
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
    ) {}

    /**
     * Submit a draft order:
     *  - Validates the customer owns it
     *  - Locks products and checks stock for each line
     *  - Deducts stock
     *  - Transitions order to 'submitted'
     *  - Records status history
     *
     * @throws CreditLimitExceededException
     * @throws InsufficientStockException
     */
    public function handle(Order $order, Customer $customer): Order
    {
        if ($order->customer_id !== $customer->id) {
            abort(403, 'Forbidden.');
        }

        if ($order->status !== OrderStatus::Draft) {
            abort(422, 'Only draft orders can be submitted.');
        }

        DB::transaction(function () use ($order, $customer) {
            $company = $customer->company();
            $credit  = $company?->credit()->lockForUpdate()->first();

            if ($credit && ! $credit->canCover($order->total)) {
                throw new CreditLimitExceededException(
                    $order->total,
                    $credit->credit_limit - $credit->balance,
                );
            }

            $productIds = $order->items->pluck('product_id');
            $products   = Product::whereIn('entity_id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('entity_id');

            // Validate all lines before touching anything
            foreach ($order->items as $item) {
                $product = $products[$item->product_id];
                if ($product->qty < $item->quantity) {
                    throw new InsufficientStockException($product->sku, $product->qty);
                }
            }

            // Deduct stock
            foreach ($order->items as $item) {
                $product = $products[$item->product_id];
                $newQty  = $product->qty - $item->quantity;
                $product->update([
                    'qty'         => $newQty,
                    'is_in_stock' => $newQty > 0,
                ]);
            }

            $credit?->increment('balance', $order->total);

            $this->orderRepository->updateStatus($order, OrderStatus::Submitted->value);
            $this->orderRepository->recordStatusHistory($order->id, OrderStatus::Submitted->value);
        });

        $submitted = $this->orderRepository->findByIdWithRelations($order->id);

        Mail::to($customer->email)->queue(new OrderSubmittedMail($submitted));

        return $submitted;
    }
}
