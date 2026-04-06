<?php

namespace App\Data;

use App\Http\Requests\StoreOrderRequest;

/**
 * Carries the input needed to create a draft order.
 *
 * Items is an array of ['product_id' => int, 'quantity' => int].
 * Shipping fields default to null — CreateOrderAction falls back to
 * the customer's company address when they are not provided.
 */
readonly class OrderData
{
    /**
     * @param  array<array{product_id: int, quantity: int}>  $items
     */
    public function __construct(
        public array   $items,
        public float   $vat_rate        = 23.00,
        public ?string $notes           = null,
        public ?string $shipping_name     = null,
        public ?string $shipping_street   = null,
        public ?string $shipping_city     = null,
        public ?string $shipping_postcode = null,
        public ?string $shipping_country  = null,
    ) {}

    public static function fromRequest(StoreOrderRequest $request): self
    {
        $v = $request->validated();

        return new self(
            items:            $v['items'],
            vat_rate:         (float) ($v['vat_rate'] ?? 23.00),
            notes:            $v['notes'] ?? null,
            shipping_name:    $v['shipping_name']     ?? null,
            shipping_street:  $v['shipping_street']   ?? null,
            shipping_city:    $v['shipping_city']     ?? null,
            shipping_postcode: $v['shipping_postcode'] ?? null,
            shipping_country: $v['shipping_country']  ?? null,
        );
    }
}
