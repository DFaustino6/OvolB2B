<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\LoginAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\CustomerResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly LoginAction $loginAction,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $result = $this->loginAction->handle(
            $request->only('email', 'password'),
            'sanctum',
        );

        $result['user']->load('companies.group', 'companies.credit', 'companyRoles.permissions');

        $company = $result['user']->companies->first();
        if ($company && $company->status !== 'approved') {
            $result['user']->tokens()->latest('id')->first()?->delete();
            abort(403, 'A sua empresa ainda não foi aprovada. Contacte o administrador.');
        }

        return response()->json([
            'token' => $result['token'],
            'data'  => new CustomerResource($result['user']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): CustomerResource
    {
        return new CustomerResource(
            $request->user()->load('companies.group', 'companies.credit', 'companyRoles.permissions')
        );
    }

    public function updateProfile(UpdateProfileRequest $request): CustomerResource
    {
        $customer = $request->user();
        $data     = $request->validated();

        if (isset($data['current_password'])) {
            if (! Hash::check($data['current_password'], $customer->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['The current password is incorrect.'],
                ]);
            }
            unset($data['current_password']);
        }

        $customer->update($data);

        return new CustomerResource(
            $customer->fresh()->load('companies.group', 'companies.credit', 'companyRoles.permissions')
        );
    }
}
