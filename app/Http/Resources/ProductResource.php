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

        if ($user && $user->isAdmin()) {
            return $this->toAdminArray();
        }

        return $this->toCustomerArray($request);
    }

    private function toAdminArray(): array
    {
        $prices = $this->relationLoaded('priceItems')
            ? $this->priceItems
            : PriceListItem::with('customerGroup')->where('product_id', $this->entity_id)->get();

        return [
            'id'         => $this->entity_id,
            'sku'        => $this->sku,
            'name'       => $this->name,
            'base_price' => number_format((float) $this->base_price, 2, '.', ''),
            'qty'        => $this->qty,
            'is_in_stock' => (bool) $this->is_in_stock,
            'prices'     => $prices->map(fn($item) => [
                'group' => $item->customerGroup->code,
                'price' => number_format((float) $item->price, 2, '.', ''),
            ])->values(),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
        ];
    }

    private function toCustomerArray(Request $request): array
    {
        $user  = $request->user();
        $price = $this->base_price;

        if ($user && $user->customer) {
            $groupId = $user->customer->customer_group_id;

            $item = $this->relationLoaded('priceItems')
                ? $this->priceItems->firstWhere('customer_group_id', $groupId)
                : PriceListItem::where('product_id', $this->entity_id)->where('customer_group_id', $groupId)->first();

            if ($item) {
                $price = $item->price;
            }
        }

        return [
            'id'         => $this->entity_id,
            'sku'        => $this->sku,
            'name'       => $this->name,
            'price'      => number_format((float) $price, 2, '.', ''),
            'qty'        => $this->qty,
            'is_in_stock' => (bool) $this->is_in_stock,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
        ];
    }
}
