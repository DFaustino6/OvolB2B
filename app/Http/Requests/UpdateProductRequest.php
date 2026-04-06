<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'sku'            => 'sometimes|string|unique:products,sku,' . $id . ',entity_id',
            'name'           => 'sometimes|string',
            'base_price'     => 'sometimes|numeric|min:0',
            'qty'            => 'sometimes|integer|min:0',
            'is_active'      => 'sometimes|boolean',
            'category_ids'   => 'sometimes|array',
            'category_ids.*' => 'integer|exists:categories,entity_id',
        ];
    }
}
