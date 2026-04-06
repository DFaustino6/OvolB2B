<?php

namespace App\Repositories\Contracts;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    /**
     * Return a paginated list of products filtered by the given criteria.
     *
     * Supported keys:
     *   name        (string) – partial match on product name
     *   sku         (string) – partial match on SKU
     *   category_id (int)    – products belonging to this category
     *   in_stock    (bool)   – true = only in-stock, false = only out-of-stock
     */
    public function filter(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): Product;

    public function create(array $data, array $categoryIds = []): Product;

    public function update(Product $product, array $data, ?array $categoryIds): Product;
}
