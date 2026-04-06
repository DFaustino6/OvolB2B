<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Auth\LoginAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    public function __construct(
        private readonly LoginAction $loginAction,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $result = $this->loginAction->handle(
            $request->only('username', 'password'),
            'admin',
        );

        return response()->json([
            'token' => $result['token'],
            'data'  => new AdminUserResource($result['user']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user('admin')->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): AdminUserResource
    {
        return new AdminUserResource($request->user('admin'));
    }
}
