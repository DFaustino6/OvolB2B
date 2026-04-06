<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku'            => 'required|string|unique:products,sku',
            'name'           => 'required|string',
            'base_price'     => 'required|numeric|min:0',
            'qty'            => 'sometimes|integer|min:0',
            'is_active'      => 'sometimes|boolean',
            'category_ids'   => 'sometimes|array',
            'category_ids.*' => 'integer|exists:categories,entity_id',
        ];
    }
}
