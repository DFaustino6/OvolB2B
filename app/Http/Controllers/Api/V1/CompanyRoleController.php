<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Customer\CreateCustomerAction;
use App\Http\Controllers\Controller;
use App\Mail\CustomerCreatedMail;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;

class CompanyRoleController extends Controller
{
    public function __construct(
        private readonly CreateCustomerAction $createCustomer,
    ) {}

    /**
     * Resolve the authenticated customer's company and abort if they are
     * not the company admin. Used for role management (admin-only).
     */
    private function guardCompanyAdmin(): Company
    {
        $customer = request()->user();
        $company  = $customer->companies()->first();

        abort_unless($company && $company->admin_customer_id === $customer->id, 403, 'Not company admin.');

        return $company;
    }

    /**
     * Resolve the company and abort unless the customer is the admin OR
     * has the company.users permission. Used for member management.
     */
    private function guardUsersPermission(): Company
    {
        $customer = request()->user();
        $company  = $customer->companies()->first();

        abort_unless($company, 403, 'No company associated.');

        $isAdmin      = $company->admin_customer_id === $customer->id;
        $hasPermission = $customer->hasPermission($company->id, 'company.users');

        abort_unless($isAdmin || $hasPermission, 403, 'Insufficient permissions.');

        return $company;
    }

    // ── Roles (company admin only) ────────────────────────────────────────

    public function indexRoles(): JsonResponse
    {
        $company = $this->guardCompanyAdmin();

        return response()->json($company->roles()->with('permissions')->get());
    }

    public function storeRole(Request $request): JsonResponse
    {
        $company = $this->guardCompanyAdmin();

        $data = $request->validate([
            'name'          => 'required|string|max:100',
            'permissions'   => 'array',
            'permissions.*' => ['string', 'in:' . implode(',', self::allPermissions())],
        ]);

        $role = $company->roles()->create(['name' => $data['name']]);

        foreach ($data['permissions'] ?? [] as $perm) {
            $role->permissions()->create(['permission' => $perm]);
        }

        return response()->json($role->load('permissions'), 201);
    }

    public function updateRole(Request $request, int $roleId): JsonResponse
    {
        $company = $this->guardCompanyAdmin();
        $role    = $company->roles()->findOrFail($roleId);

        $data = $request->validate([
            'name'          => 'sometimes|string|max:100',
            'permissions'   => 'array',
            'permissions.*' => ['string', 'in:' . implode(',', self::allPermissions())],
        ]);

        if (isset($data['name'])) {
            $role->update(['name' => $data['name']]);
        }

        if (isset($data['permissions'])) {
            $role->permissions()->delete();
            foreach ($data['permissions'] as $perm) {
                $role->permissions()->create(['permission' => $perm]);
            }
        }

        return response()->json($role->fresh('permissions'));
    }

    public function destroyRole(int $roleId): Response
    {
        $company = $this->guardCompanyAdmin();
        $role    = $company->roles()->findOrFail($roleId);
        $role->delete();

        return response()->noContent();
    }

    // ── Members (admin OR company.users permission) ───────────────────────

    public function indexUsers(): JsonResponse
    {
        $company = $this->guardUsersPermission();

        $users = $company->customers()->with(['companyRoles' => function ($q) use ($company) {
            $q->where('company_id', $company->id);
        }])->get()->map(function ($c) use ($company) {
            return [
                'id'       => $c->id,
                'name'     => $c->name,
                'email'    => $c->email,
                'is_admin' => $company->admin_customer_id === $c->id,
                'roles'    => $c->companyRoles->pluck('name'),
                'role_ids' => $c->companyRoles->pluck('id'),
            ];
        });

        return response()->json($users);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $company = $this->guardUsersPermission();

        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|email',
            'role_ids'   => 'array',
            'role_ids.*' => 'integer|exists:company_roles,id',
        ]);

        $existing = \App\Models\Customer::where('email', $data['email'])->first();

        if ($existing) {
            // Already a member of this company?
            abort_if(
                $company->customers()->where('customers.id', $existing->id)->exists(),
                422,
                'Este utilizador já pertence à empresa.'
            );

            // Re-attach to company
            $company->customers()->attach($existing->id);
            $customer    = $existing;
            $newAccount  = false;
        } else {
            $result = $this->createCustomer->handle(
                array_intersect_key($data, array_flip(['first_name', 'last_name', 'email'])),
                $company->id,
            );
            Mail::to($result->customer->email)
                ->queue(new CustomerCreatedMail($result->customer, $result->plainPassword));
            $customer   = $result->customer;
            $newAccount = true;
        }

        if (! empty($data['role_ids'])) {
            $validIds = $company->roles()->pluck('id')->toArray();
            $roleIds  = array_intersect($data['role_ids'], $validIds);
            $customer->companyRoles()->attach($roleIds);
        }

        return response()->json([
            'id'          => $customer->id,
            'name'        => $customer->name,
            'email'       => $customer->email,
            'new_account' => $newAccount,
        ], 201);
    }

    public function assignRoles(Request $request, int $customerId): JsonResponse
    {
        $company  = $this->guardUsersPermission();
        $customer = $company->customers()->findOrFail($customerId);

        $data = $request->validate([
            'role_ids'   => 'required|array',
            'role_ids.*' => 'integer|exists:company_roles,id',
        ]);

        $validIds = $company->roles()->pluck('id')->toArray();
        $roleIds  = array_intersect($data['role_ids'], $validIds);

        $customer->companyRoles()->detach($company->roles()->pluck('id')->toArray());
        $customer->companyRoles()->attach($roleIds);

        return response()->json(['assigned' => array_values($roleIds)]);
    }

    public function removeUser(int $customerId): Response
    {
        $company  = $this->guardUsersPermission();
        $customer = $company->customers()->findOrFail($customerId);

        abort_if($company->admin_customer_id === $customer->id, 422, 'Cannot remove the company admin.');

        $company->customers()->detach($customerId);
        $customer->companyRoles()->detach($company->roles()->pluck('id')->toArray());

        return response()->noContent();
    }

    // ── Available permissions ─────────────────────────────────────────────

    public static function allPermissions(): array
    {
        return [
            'orders.view',
            'orders.create',
            'orders.submit',
            'orders.cancel',
            'company.users',
        ];
    }

    public function permissions(): JsonResponse
    {
        return response()->json(self::allPermissions());
    }
}
