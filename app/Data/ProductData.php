<?php

namespace App\Data;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;

/**
 * Represents the scalar fields for creating or updating a product.
 * Null means "not provided" (update scenario). The repository filters
 * nulls out, so only present fields are written.
 *
 * Category assignments are kept separate (array of IDs) since they are
 * a relation sync, not a product column.
 */
readonly class ProductData
{
    public function __construct(
        public ?string $name       = null,
        public ?string $sku        = null,
        public ?float  $base_price = null,
        public ?int    $qty        = null,
        public ?bool   $is_active  = null,
    ) {}

    public static function fromStoreRequest(StoreProductRequest $request): self
    {
        $v = $request->validated();

        return new self(
            name:       $v['name'],
            sku:        $v['sku'],
            base_price: (float) $v['base_price'],
            qty:        (int) ($v['qty'] ?? 0),
        );
    }

    public static function fromUpdateRequest(UpdateProductRequest $request): self
    {
        $v = $request->validated();

        return new self(
            name:       $v['name']       ?? null,
            sku:        $v['sku']        ?? null,
            base_price: isset($v['base_price']) ? (float) $v['base_price'] : null,
            qty:        isset($v['qty'])        ? (int)   $v['qty']        : null,
            is_active:  isset($v['is_active'])  ? (bool)  $v['is_active']  : null,
        );
    }

    /** Returns only fields that were explicitly set (non-null). */
    public function toArray(): array
    {
        return array_filter([
            'name'       => $this->name,
            'sku'        => $this->sku,
            'base_price' => $this->base_price,
            'qty'        => $this->qty,
            'is_active'  => $this->is_active,
        ], fn($v) => $v !== null);
    }
}
