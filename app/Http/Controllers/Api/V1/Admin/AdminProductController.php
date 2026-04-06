<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Product\CreateProductAction;
use App\Actions\Product\GetProductAction;
use App\Actions\Product\ListProductsAction;
use App\Actions\Product\UpdateProductAction;
use App\Data\ProductData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\PriceListItem;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdminProductController extends Controller
{
    public function __construct(
        private readonly ListProductsAction  $listProductsAction,
        private readonly GetProductAction    $getProductAction,
        private readonly CreateProductAction $createProductAction,
        private readonly UpdateProductAction $updateProductAction,
    ) {}

    public function index(Request $request)
    {
        $products = $this->listProductsAction->handle(
            filters: $request->only(['search', 'category_id', 'in_stock']),
            perPage: (int) $request->query('per_page', 20),
        );

        return ProductResource::collection($products)
            ->additional([
                'meta' => [
                    'current_page' => $products->currentPage(),
                    'last_page'    => $products->lastPage(),
                    'total'        => $products->total(),
                ],
            ]);
    }

    public function show(int $id)
    {
        return new ProductResource($this->getProductAction->handle($id));
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();

        $product = $this->createProductAction->handle(
            data:        ProductData::fromStoreRequest($request),
            categoryIds: $validated['category_ids'] ?? [],
        );

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    public function update(UpdateProductRequest $request, int $id)
    {
        $product   = $this->getProductAction->handle($id);
        $validated = $request->validated();

        $updated = $this->updateProductAction->handle(
            product:     $product,
            data:        ProductData::fromUpdateRequest($request),
            categoryIds: array_key_exists('category_ids', $validated) ? $validated['category_ids'] : null,
        );

        return new ProductResource($updated);
    }

    /**
     * Sync tier prices for a product (replaces all existing prices).
     * PUT /admin/products/{id}/prices
     * Body: { prices: [{customer_group_id, price}] }
     */
    public function syncPrices(Request $request, int $id): Response
    {
        $request->validate([
            'prices'                       => 'required|array',
            'prices.*.customer_group_id'   => 'required|integer|exists:customer_groups,id',
            'prices.*.price'               => 'required|numeric|min:0',
        ]);

        $product = $this->getProductAction->handle($id);

        PriceListItem::where('product_id', $product->entity_id)->delete();

        foreach ($request->input('prices') as $tier) {
            PriceListItem::create([
                'product_id'        => $product->entity_id,
                'customer_group_id' => $tier['customer_group_id'],
                'price'             => $tier['price'],
            ]);
        }

        return response()->noContent();
    }
}
