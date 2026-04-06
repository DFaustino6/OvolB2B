<?php

namespace App\Actions\Product;

use App\Data\ProductData;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Support\Facades\Cache;

readonly class CreateProductAction
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
    ) {}

    public function handle(ProductData $data, array $categoryIds = []): Product
    {
        $product = $this->productRepository->create($data->toArray(), $categoryIds);

        Cache::tags('products')->flush();

        return $product;
    }
}
