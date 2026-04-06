<?php

namespace App\Actions\Product;

use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

readonly class ListProductsAction
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
    ) {}

    public function handle(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->filter($filters, $perPage);
    }
}
