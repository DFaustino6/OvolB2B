<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $customer = $this->customer;
        $company  = $customer?->companies->first();

        return [
            'id'           => $this->id,
            'status'       => $this->status->value,
            'status_label' => $this->orderStatus?->label ?? $this->status->value,
            'subtotal'     => number_format((float) $this->subtotal, 2, '.', ''),
            'vat_rate'     => number_format((float) $this->vat_rate, 2, '.', ''),
            'vat_amount'   => number_format((float) $this->vat_amount, 2, '.', ''),
            'total'        => number_format((float) $this->total, 2, '.', ''),
            'notes'        => $this->notes,
            'shipping'     => [
                'name'     => $this->shipping_name,
                'street'   => $this->shipping_street,
                'city'     => $this->shipping_city,
                'postcode' => $this->shipping_postcode,
                'country'  => $this->shipping_country,
            ],
            'customer'     => $customer ? [
                'id'      => $customer->id,
                'name'    => $customer->name,
                'email'   => $customer->email,
                'company' => $company?->name,
                'group'   => $company?->group?->code,
            ] : null,
            'items' => $this->whenLoaded('items', fn() =>
                $this->items->map(fn($item) => [
                    'product_id' => $item->product_id,
                    'sku'        => $item->product?->sku,
                    'name'       => $item->product?->name,
                    'quantity'   => $item->quantity,
                    'price'      => number_format((float) $item->price, 2, '.', ''),
                    'row_total'  => number_format((float) $item->row_total, 2, '.', ''),
                ])
            ),
            'status_history' => $this->whenLoaded('statusHistory', fn() =>
                $this->statusHistory->map(fn($h) => [
                    'status'       => $h->status,
                    'status_label' => $h->orderStatus?->label ?? $h->status,
                    'created_at'   => $h->created_at->format('d/m/Y H:i'),
                ])
            ),
            'created_at' => $this->created_at->format('d/m/Y H:i'),
        ];
    }
}
