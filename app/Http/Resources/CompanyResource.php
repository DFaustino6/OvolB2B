<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'nif'              => $this->nif,
            'status'           => $this->status,
            'admin_customer_id' => $this->admin_customer_id,
            'address'   => [
                'street'   => $this->street,
                'city'     => $this->city,
                'postcode' => $this->postcode,
                'country'  => $this->country ? [
                    'id'       => $this->country->id,
                    'name'     => $this->country->name,
                    'iso_code' => $this->country->iso_code,
                ] : null,
            ],
            'telephone'  => $this->telephone,
            'group'      => $this->group?->code,
            'credit'     => $this->credit ? [
                'credit_limit' => number_format((float) $this->credit->credit_limit, 2, '.', ''),
                'balance'      => number_format((float) $this->credit->balance, 2, '.', ''),
                'available'    => number_format((float) ($this->credit->credit_limit - $this->credit->balance), 2, '.', ''),
                'payment_days' => $this->credit->payment_days,
            ] : null,
            'customers_count' => $this->whenLoaded('customers', fn() => $this->customers->count()),
        ];
    }
}
