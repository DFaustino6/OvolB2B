<?php

namespace App\Http\Resources;

use App\Models\PriceListItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        // On admin routes the default guard may return null; check request guard explicitly
        $isAdmin = $user instanceof \App\Models\AdminUser;

        if ($isAdmin) {
            return $this->toAdminArray();
        }

        return $this->toCustomerArray($user);
    }

    private function toAdminArray(): array
    {
        $prices = $this->relationLoaded('priceItems')
            ? $this->priceItems
            : PriceListItem::with('customerGroup')->where('product_id', $this->entity_id)->get();

        return [
            'id'          => $this->entity_id,
            'sku'         => $this->sku,
            'name'        => $this->name,
            'base_price'  => number_format((float) $this->base_price, 2, '.', ''),
            'qty'         => $this->qty,
            'is_in_stock' => (bool) $this->is_in_stock,
            'is_active'   => (bool) $this->is_active,
            'prices'      => $prices->map(fn($item) => [
                'group' => $item->customerGroup->code,
                'price' => number_format((float) $item->price, 2, '.', ''),
            ])->values(),
            'categories'  => CategoryResource::collection($this->whenLoaded('categories')),
            'gallery'     => $this->whenLoaded('gallery', fn() =>
                $this->gallery->map(fn($img) => [
                    'id'       => $img->id,
                    'url'      => asset('storage/' . $img->path),
                    'alt'      => $img->alt,
                    'position' => $img->position,
                ])->values()
            ),
        ];
    }

    private function toCustomerArray(?object $user): array
    {
        $price = $this->base_price;

        if ($user instanceof \App\Models\Customer) {
            // Cache the group ID on the user object for the duration of the request
            // to avoid N+1 queries when rendering a collection
            if (! isset($user->_resolvedGroupId)) {
                $company = $user->companies()->first();
                $user->_resolvedGroupId = $company?->customer_group_id ?: false;
            }

            $groupId = $user->_resolvedGroupId ?: null;

            if ($groupId) {
                $item = $this->relationLoaded('priceItems')
                    ? $this->priceItems->firstWhere('customer_group_id', $groupId)
                    : PriceListItem::where('product_id', $this->entity_id)
                        ->where('customer_group_id', $groupId)
                        ->first();

                if ($item) {
                    $price = $item->price;
                }
            }
        }

        return [
            'id'          => $this->entity_id,
            'sku'         => $this->sku,
            'name'        => $this->name,
            'price'       => number_format((float) $price, 2, '.', ''),
            'qty'         => $this->qty,
            'is_in_stock' => (bool) $this->is_in_stock,
            'categories'  => CategoryResource::collection($this->whenLoaded('categories')),
            'gallery'     => $this->whenLoaded('gallery', fn() =>
                $this->gallery->map(fn($img) => [
                    'id'       => $img->id,
                    'url'      => asset('storage/' . $img->path),
                    'alt'      => $img->alt,
                    'position' => $img->position,
                ])->values()
            ),
        ];
    }
}
