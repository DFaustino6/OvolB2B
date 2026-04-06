<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'              => 'required|string|max:255',
            'nif'               => 'nullable|string|unique:companies,nif',
            'street'            => 'nullable|string',
            'city'              => 'nullable|string',
            'postcode'          => 'nullable|string',
            'telephone'         => 'nullable|string',
            'country_id'        => 'nullable|exists:countries,id',
            'customer_group_id' => 'required|exists:customer_groups,id',
            'credit_limit'      => 'required|numeric|min:0',
            'payment_days'      => 'required|integer|min:0',
        ];
    }
}
