<?php

namespace App\Actions\Order;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Mail\OrderStatusChangedMail;
use App\Models\Order;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;

readonly class UpdateOrderStatusAction
{
    private const TRANSITIONS = [
        'submitted' => ['approved', 'cancelled'],
        'approved'  => ['preparing', 'cancelled'],
        'preparing' => ['shipped', 'cancelled'],
    ];

    public function __construct(
        private OrderRepositoryInterface $orderRepository,
    ) {}

    /**
     * Transition an order to a new status (admin only).
     *
     * Handles stock restoration when cancelling a non-draft order,
     * then updates the order, records history, and publishes a Redis event.
     *
     * @throws InvalidStatusTransitionException
     */
    public function handle(Order $order, OrderStatus $newStatus): Order
    {
        $allowed = self::TRANSITIONS[$order->status->value] ?? [];

        if (! in_array($newStatus->value, $allowed, true)) {
            throw new InvalidStatusTransitionException($order->status->value, $newStatus->value);
        }

        DB::transaction(function () use ($order, $newStatus) {
            // Restore stock and credit when cancelling an active order
            if ($newStatus === OrderStatus::Cancelled &&
                in_array($order->status, [OrderStatus::Submitted, OrderStatus::Approved, OrderStatus::Preparing], true)) {

                $productIds = $order->items->pluck('product_id');
                $products   = Product::whereIn('entity_id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('entity_id');

                foreach ($order->items as $item) {
                    $product = $products[$item->product_id];
                    $newQty  = $product->qty + $item->quantity;
                    $product->update([
                        'qty'         => $newQty,
                        'is_in_stock' => $newQty > 0,
                    ]);
                }

                $order->loadMissing('customer');
                $company = $order->customer->company();
                $credit  = $company?->credit()->lockForUpdate()->first();
                $credit?->decrement('balance', $order->total);
            }

            $this->orderRepository->updateStatus($order, $newStatus->value);
            $this->orderRepository->recordStatusHistory($order->id, $newStatus->value);
        });

        $updated = $this->orderRepository->findByIdWithRelations($order->id);

        Redis::publish('order.status.updated', json_encode([
            'order_id'     => $updated->id,
            'status'       => $updated->status->value,
            'status_label' => $updated->orderStatus?->label ?? $updated->status->value,
            'customer_id'  => $updated->customer_id,
        ]));

        $statusLabel = $updated->orderStatus?->label ?? $updated->status->value;

        Mail::to($updated->customer->email)
            ->queue(new OrderStatusChangedMail($updated, $statusLabel));

        return $updated;
    }
}
