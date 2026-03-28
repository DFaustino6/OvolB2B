<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->user->name,
            'email'         => $this->user->email,
            'group'         => $this->group->code,
            'credit_limit'  => number_format((float) $this->credit_limit, 2, '.', ''),
            'payment_days'  => $this->payment_days,
        ];
    }
}
