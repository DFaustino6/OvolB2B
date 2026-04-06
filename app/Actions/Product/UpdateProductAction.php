<?php

namespace App\Actions\Product;

use App\Data\ProductData;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

readonly class UpdateProductAction
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
    ) {}

    public function handle(Product $product, ProductData $data, ?array $categoryIds): Product
    {
        $updated = $this->productRepository->update($product, $data->toArray(), $categoryIds);

        Cache::tags('products')->flush();

        return $updated;
    }
}
