<?php

namespace App\Actions\Product;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;

readonly class GetProductAction
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
    ) {}

    public function handle(int $id): Product
    {
        return $this->productRepository->findById($id);
    }
}
