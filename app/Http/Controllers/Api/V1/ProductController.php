<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Product\GetProductAction;
use App\Actions\Product\ListProductsAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ListProductsAction $listProductsAction,
        private readonly GetProductAction   $getProductAction,
    ) {}

    public function index(Request $request)
    {
        $products = $this->listProductsAction->handle(
            filters: array_merge($request->only(['search', 'category_id', 'in_stock']), ['is_active' => true]),
            perPage: (int) $request->query('per_page', 15),
        );

        return ProductResource::collection($products);
    }

    public function show(int $id)
    {
        return new ProductResource($this->getProductAction->handle($id));
    }
}
