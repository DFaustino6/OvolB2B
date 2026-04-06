<?php

use App\Http\Controllers\Api\V1\Admin\AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\AdminCompanyController;
use App\Http\Controllers\Api\V1\Admin\AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\AdminProductController;
use App\Http\Controllers\Api\V1\Admin\AdminProductImageController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\CompanyRoleController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Models\Country;
use App\Models\CustomerGroup;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer routes  (guard: sanctum → customers table)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {

    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', \App\Http\Middleware\EnsureCompanyApproved::class])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me',          [AuthController::class, 'me']);
        Route::patch('/me',        [AuthController::class, 'updateProfile']);

        Route::get('/products',      [ProductController::class, 'index']);
        Route::get('/products/{id}', [ProductController::class, 'show']);

        // Categories read-only for catalog filter
        Route::get('/categories', [AdminCategoryController::class, 'index']);

        Route::get('/company/users', [CompanyController::class, 'users']);

        // Company admin — roles & user management
        Route::get('/company/permissions',           [CompanyRoleController::class, 'permissions']);
        Route::get('/company/roles',                 [CompanyRoleController::class, 'indexRoles']);
        Route::post('/company/roles',                [CompanyRoleController::class, 'storeRole']);
        Route::patch('/company/roles/{roleId}',      [CompanyRoleController::class, 'updateRole']);
        Route::delete('/company/roles/{roleId}',     [CompanyRoleController::class, 'destroyRole']);
        Route::get('/company/members',               [CompanyRoleController::class, 'indexUsers']);
        Route::post('/company/members',              [CompanyRoleController::class, 'storeUser']);
        Route::patch('/company/members/{id}/roles',  [CompanyRoleController::class, 'assignRoles']);
        Route::delete('/company/members/{id}',       [CompanyRoleController::class, 'removeUser']);

        Route::get('/orders',               [OrderController::class, 'index']);
        Route::post('/orders',              [OrderController::class, 'store']);
        Route::get('/orders/{id}',          [OrderController::class, 'show']);
        Route::post('/orders/{id}/submit',  [OrderController::class, 'submit']);
        Route::post('/orders/{id}/reorder', [OrderController::class, 'reorder']);
        Route::delete('/orders/{id}',       [OrderController::class, 'destroy']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin routes  (guard: admin → admin_users table)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->group(function () {

        Route::post('/auth/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login');

        Route::middleware('auth:admin')->group(function () {
            Route::post('/auth/logout', [AdminAuthController::class, 'logout']);
            Route::get('/me',           [AdminAuthController::class, 'me']);

            // Dashboard
            Route::get('/dashboard', [AdminDashboardController::class, 'index']);

            // Reference data for forms
            Route::get('/countries',       fn() => Country::orderBy('name')->get(['id', 'name', 'iso_code']));
            Route::get('/customer-groups', fn() => CustomerGroup::orderBy('code')->get(['id', 'code']));

            // Company management
            Route::get('/companies',                   [AdminCompanyController::class, 'index']);
            Route::get('/companies/{id}',             [AdminCompanyController::class, 'show']);
            Route::post('/companies',                 [AdminCompanyController::class, 'store']);
            Route::patch('/companies/{id}',           [AdminCompanyController::class, 'update']);
            Route::patch('/companies/{id}/status',    [AdminCompanyController::class, 'updateStatus']);
            Route::delete('/companies/{id}',          [AdminCompanyController::class, 'destroy']);

            // Customer management
            Route::get('/customers',         [AdminCustomerController::class, 'index']);
            Route::get('/customers/{id}',    [AdminCustomerController::class, 'show']);
            Route::post('/customers',        [AdminCustomerController::class, 'store']);
            Route::patch('/customers/{id}',  [AdminCustomerController::class, 'update']);
            Route::delete('/customers/{id}', [AdminCustomerController::class, 'destroy']);

            // Product management
            Route::get('/products',                    [AdminProductController::class, 'index']);
            Route::get('/products/{id}',               [AdminProductController::class, 'show']);
            Route::post('/products',                   [AdminProductController::class, 'store']);
            Route::patch('/products/{id}',             [AdminProductController::class, 'update']);
            Route::put('/products/{id}/prices',        [AdminProductController::class, 'syncPrices']);

            // Customer groups
            Route::post('/customer-groups',            [\App\Http\Controllers\Api\V1\Admin\AdminCustomerGroupController::class, 'store']);
            Route::patch('/customer-groups/{id}',      [\App\Http\Controllers\Api\V1\Admin\AdminCustomerGroupController::class, 'update']);
            Route::delete('/customer-groups/{id}',     [\App\Http\Controllers\Api\V1\Admin\AdminCustomerGroupController::class, 'destroy']);

            // Product gallery
            Route::post('/products/{productId}/images',              [AdminProductImageController::class, 'store']);
            Route::delete('/products/{productId}/images/{imageId}',  [AdminProductImageController::class, 'destroy']);

            // Category management
            Route::get('/categories',         [AdminCategoryController::class, 'index']);
            Route::get('/categories/{id}',    [AdminCategoryController::class, 'show']);
            Route::post('/categories',        [AdminCategoryController::class, 'store']);
            Route::patch('/categories/{id}',  [AdminCategoryController::class, 'update']);
            Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy']);

            // Order management
            Route::get('/orders',               [AdminOrderController::class, 'index']);
            Route::get('/orders/{id}',          [AdminOrderController::class, 'show']);
            Route::patch('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
        });
    });

});
