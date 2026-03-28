<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $cacheKey = 'products:' . md5(json_encode($request->query()));

        $products = Cache::tags('products')->remember($cacheKey, 300, function () use ($request) {
            $query = Product::with(['categories', 'priceItems.customerGroup']);

            if ($request->filled('sku')) {
                $query->where('sku', 'like', '%' . $request->sku . '%');
            }

            if ($request->filled('name')) {
                $query->where('name', 'like', '%' . $request->name . '%');
            }

            if ($request->filled('category_id')) {
                $query->whereHas('categories', fn($q) => $q->where('categories.entity_id', $request->category_id));
            }

            if ($request->filled('in_stock')) {
                $query->where('is_in_stock', (bool) $request->in_stock);
            }

            return $query->paginate($request->get('per_page', 15));
        });

        return ProductResource::collection($products);
    }

    public function show(int $id)
    {
        $product = Product::with(['categories', 'priceItems.customerGroup'])->findOrFail($id);

        return new ProductResource($product);
    }

    public function store(Request $request)
    {
        $request->validate([
            'sku'            => 'required|string|unique:products,sku',
            'name'           => 'required|string',
            'base_price'     => 'required|numeric|min:0',
            'category_ids'   => 'sometimes|array',
            'category_ids.*' => 'integer|exists:categories,entity_id',
        ]);

        $product = Product::create($request->only(['sku', 'name', 'base_price']));

        if ($request->filled('category_ids')) {
            $product->categories()->attach($request->category_ids);
        }

        Cache::tags('products')->flush();

        return (new ProductResource($product->load(['categories', 'priceItems.customerGroup'])))->response()->setStatusCode(201);
    }

    public function update(Request $request, int $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'sku'            => 'sometimes|string|unique:products,sku,' . $id . ',entity_id',
            'name'           => 'sometimes|string',
            'base_price'     => 'sometimes|numeric|min:0',
            'category_ids'   => 'sometimes|array',
            'category_ids.*' => 'integer|exists:categories,entity_id',
        ]);

        $product->update($request->only(['sku', 'name', 'base_price']));

        if ($request->filled('category_ids')) {
            $product->categories()->sync($request->category_ids);
        }

        Cache::tags('products')->flush();

        return new ProductResource($product->load(['categories', 'priceItems.customerGroup']));
    }
}