<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $company   = $this->companies->first();
        $isAdmin   = $company && $company->admin_customer_id === $this->id;

        // Collect effective permissions: admin gets all, others get their role permissions
        if ($company && ! $isAdmin) {
            $permissions = $this->relationLoaded('companyRoles')
                ? $this->companyRoles
                    ->where('company_id', $company->id)
                    ->flatMap(fn($r) => $r->permissions->pluck('permission'))
                    ->unique()->values()->all()
                : [];
        } else {
            $permissions = $isAdmin
                ? \App\Http\Controllers\Api\V1\CompanyRoleController::allPermissions()
                : [];
        }

        return [
            'id'               => $this->id,
            'first_name'       => $this->first_name,
            'last_name'        => $this->last_name,
            'name'             => $this->name,
            'email'            => $this->email,
            'is_company_admin' => $isAdmin,
            'permissions'      => $permissions,
            'company'         => $company ? [
                'id'                => $company->id,
                'name'              => $company->name,
                'nif'               => $company->nif,
                'street'            => $company->street,
                'city'              => $company->city,
                'postcode'          => $company->postcode,
                'telephone'         => $company->telephone,
                'group'             => $company->group?->code,
                'status'            => $company->status,
                'admin_customer_id' => $company->admin_customer_id,
                'credit'            => $company->credit ? [
                    'credit_limit' => number_format((float) $company->credit->credit_limit, 2, '.', ''),
                    'balance'      => number_format((float) $company->credit->balance, 2, '.', ''),
                    'available'    => number_format((float) ($company->credit->credit_limit - $company->credit->balance), 2, '.', ''),
                    'payment_days' => $company->credit->payment_days,
                ] : null,
            ] : null,
        ];
    }
}
