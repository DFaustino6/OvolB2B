<?php

namespace App\Repositories;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentProductRepository implements ProductRepositoryInterface
{
    /**
     * Maps a query-string key to a closure that applies it to the Builder.
     * To add a new filter: add one entry here. No other code changes needed.
     *
     * @var array<string, \Closure(Builder, mixed): void>
     */
    private array $filterMap = [];

    public function __construct()
    {
        $this->filterMap = [
            'search' => function (Builder $q, string $v): void {
                $q->where(function (Builder $q) use ($v) {
                    $q->where('name', 'like', "%{$v}%")
                      ->orWhere('sku',  'like', "%{$v}%");
                });
            },

            'category_id' => function (Builder $q, string $v): void {
                $q->whereHas('categories', function (Builder $q) use ($v) {
                    $q->where('categories.entity_id', (int) $v);
                });
            },

            'in_stock' => function (Builder $q, mixed $v): void {
                $bool = filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($bool !== null) {
                    $q->where('is_in_stock', $bool);
                }
            },

            'is_active' => function (Builder $q, mixed $v): void {
                $bool = filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($bool !== null) {
                    $q->where('is_active', $bool);
                }
            },
        ];
    }

    public function filter(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Product::with(['categories', 'priceItems.customerGroup', 'gallery']);

        foreach ($this->filterMap as $key => $apply) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $apply($query, $filters[$key]);
            }
        }

        return $query->orderBy('name')->paginate($perPage);
    }

    public function findById(int $id): Product
    {
        return Product::with(['categories', 'priceItems.customerGroup', 'gallery'])->findOrFail($id);
    }

    public function create(array $data, array $categoryIds = []): Product
    {
        $product = Product::create([
            'sku'         => $data['sku'],
            'name'        => $data['name'],
            'base_price'  => $data['base_price'],
            'qty'         => $data['qty'] ?? 0,
            'is_in_stock' => ($data['qty'] ?? 0) > 0,
            'is_active'   => $data['is_active'] ?? true,
        ]);

        if ($categoryIds) {
            $product->categories()->sync($categoryIds ?? []);
        }

        return $product->load(['categories', 'priceItems.customerGroup', 'gallery']);
    }

    public function update(Product $product, array $data, ?array $categoryIds): Product
    {
        $updateData = array_intersect_key($data, array_flip(['sku', 'name', 'base_price', 'is_active']));

        if (isset($data['qty'])) {
            $updateData['qty']         = $data['qty'];
            $updateData['is_in_stock'] = $data['qty'] > 0;
        }

        $product->update($updateData);

        if ($categoryIds !== null) {
            $product->categories()->sync($categoryIds);
        }

        return $product->load(['categories', 'priceItems.customerGroup', 'gallery']);
    }
}
