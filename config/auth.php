<?php

use App\Models\AdminUser;
use App\Models\Customer;

return [

    'defaults' => [
        'guard'     => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'customers'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | web     — session guard for the browser UI (unused in API-only flows)
    | sanctum  — token guard for customers (checks the `customers` table)
    | admin    — token guard for backoffice admins (checks the `admin_users` table)
    |
    | When a request arrives with a Bearer token, the guard resolves which
    | model/table to look the token up against. Two separate guards means a
    | customer token is completely useless on admin routes and vice-versa.
    |
    */

    'guards' => [
        'web' => [
            'driver'   => 'session',
            'provider' => 'customers',
        ],

        'sanctum' => [
            'driver'   => 'sanctum',
            'provider' => 'customers',
        ],

        'admin' => [
            'driver'   => 'sanctum',
            'provider' => 'admin_users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | Providers tell each guard which Eloquent model (and therefore which DB
    | table) to query when resolving a token or credentials.
    |
    | customers   → App\Models\Customer  (table: customers)
    | admin_users → App\Models\AdminUser (table: admin_users)
    |
    */

    'providers' => [
        'customers' => [
            'driver' => 'eloquent',
            'model'  => Customer::class,
        ],

        'admin_users' => [
            'driver' => 'eloquent',
            'model'  => AdminUser::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    */

    'passwords' => [
        'customers' => [
            'provider' => 'customers',
            'table'    => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire'   => 60,
            'throttle' => 60,
        ],

        'admin_users' => [
            'provider' => 'admin_users',
            'table'    => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire'   => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
