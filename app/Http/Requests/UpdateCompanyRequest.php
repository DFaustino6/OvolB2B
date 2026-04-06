<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name'              => 'sometimes|string|max:255',
            'nif'               => 'sometimes|nullable|string|unique:companies,nif,' . $id,
            'street'            => 'sometimes|nullable|string',
            'city'              => 'sometimes|nullable|string',
            'postcode'          => 'sometimes|nullable|string',
            'telephone'         => 'sometimes|nullable|string',
            'country_id'        => 'sometimes|nullable|exists:countries,id',
            'customer_group_id' => 'sometimes|exists:customer_groups,id',
            'credit_limit'      => 'sometimes|numeric|min:0',
            'payment_days'      => 'sometimes|integer|min:0',
            'status'            => 'sometimes|in:pending,approved,rejected',
            'admin_customer_id' => 'sometimes|nullable|exists:customers,id',
        ];
    }
}
