<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,entity_id',
            'items.*.quantity'   => 'required|integer|min:1',
            'notes'              => 'nullable|string',
            'vat_rate'           => 'sometimes|numeric|min:0|max:100',
            'shipping_name'      => 'sometimes|nullable|string|max:255',
            'shipping_street'    => 'sometimes|nullable|string|max:255',
            'shipping_city'      => 'sometimes|nullable|string|max:255',
            'shipping_postcode'  => 'sometimes|nullable|string|max:20',
            'shipping_country'   => 'sometimes|nullable|string|max:100',
        ];
    }
}
