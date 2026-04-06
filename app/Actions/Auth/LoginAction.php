<?php

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Hash;

readonly class LoginAction
{
    /**
     * Verify credentials against the guard's Eloquent model and issue a Sanctum token.
     *
     * Why not Auth::guard($guard)->attempt()?
     *   The `sanctum` and `admin` guards are RequestGuard instances — they read tokens
     *   from incoming requests but do NOT support attempt(). Only SessionGuard does.
     *   We resolve the model from config and verify the password directly instead.
     *
     * $credentials for customers:   ['email'    => ..., 'password' => ...]
     * $credentials for admin_users: ['username' => ..., 'password' => ...]
     *
     * @throws \RuntimeException on invalid credentials
     */
    public function handle(array $credentials, string $guard): array
    {
        $guardConfig    = config("auth.guards.{$guard}");
        $providerConfig = config("auth.providers.{$guardConfig['provider']}");
        $modelClass     = $providerConfig['model'];

        // Determine the login field: everything except 'password'
        $field = isset($credentials['username']) ? 'username' : 'email';

        $user = $modelClass::where($field, $credentials[$field])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            abort(401, 'Invalid credentials.');
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return [
            'token' => $token,
            'user'  => $user,
        ];
    }
}
