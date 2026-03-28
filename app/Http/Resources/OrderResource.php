<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'status'         => $this->status,
            'status_label'   => $this->orderStatus?->label,
            'total'          => number_format((float) $this->total, 2, '.', ''),
            'notes'          => $this->notes,
            'customer'       => [
                'id'    => $this->customer->id,
                'name'  => $this->customer->user->name,
                'email' => $this->customer->user->email,
                'group' => $this->customer->group->code,
            ],
            'items'          => $this->whenLoaded('items', fn() =>
                $this->items->map(fn($item) => [
                    'product_id' => $item->product_id,
                    'sku'        => $item->product->sku,
                    'name'       => $item->product->name,
                    'quantity'   => $item->quantity,
                    'price'      => number_format((float) $item->price, 2, '.', ''),
                    'row_total'  => number_format((float) $item->row_total, 2, '.', ''),
                ])
            ),
            'status_history' => $this->whenLoaded('statusHistory', fn() =>
                $this->statusHistory->map(fn($h) => [
                    'status'       => $h->status,
                    'status_label' => $h->orderStatus?->label,
                    'created_at'   => $h->created_at->toDateTimeString(),
                ])
            ),
            'created_at'     => $this->created_at->toDateTimeString(),
        ];
    }
}
