<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class AdminProductImageController extends Controller
{
    public function store(StoreProductImageRequest $request, int $productId): JsonResponse
    {
        $product = Product::findOrFail($productId);

        $path = $request->file('image')->store('products/' . $productId, 'public');

        $image = $product->gallery()->create([
            'path'     => $path,
            'alt'      => $request->validated()['alt'] ?? null,
            'position' => $request->validated()['position'] ?? $product->gallery()->count(),
        ]);

        return response()->json([
            'data' => [
                'id'       => $image->id,
                'url'      => asset('storage/' . $image->path),
                'alt'      => $image->alt,
                'position' => $image->position,
            ],
        ], 201);
    }

    public function destroy(int $productId, int $imageId): JsonResponse
    {
        $image = ProductImage::where('product_id', $productId)->findOrFail($imageId);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return response()->json(['message' => 'Image deleted.']);
    }
}
