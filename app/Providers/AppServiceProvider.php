<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\Customer;
use App\Policies\CompanyPolicy;
use App\Policies\CustomerPolicy;
use App\Repositories\Contracts\AdminUserRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\EloquentAdminUserRepository;
use App\Repositories\EloquentCategoryRepository;
use App\Repositories\EloquentCompanyRepository;
use App\Repositories\EloquentCustomerRepository;
use App\Repositories\EloquentOrderRepository;
use App\Repositories\EloquentProductRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AdminUserRepositoryInterface::class, EloquentAdminUserRepository::class);
        $this->app->bind(CustomerRepositoryInterface::class,  EloquentCustomerRepository::class);
        $this->app->bind(CompanyRepositoryInterface::class,   EloquentCompanyRepository::class);
        $this->app->bind(ProductRepositoryInterface::class,   EloquentProductRepository::class);
        $this->app->bind(OrderRepositoryInterface::class,     EloquentOrderRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class,  EloquentCategoryRepository::class);
    }

    public function boot(): void
    {
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Company::class,  CompanyPolicy::class);

        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perMinute(5)->by($request->input('email') . '|' . $request->ip()),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perMinute(5)->by($request->input('username') . '|' . $request->ip()),
            ];
        });
    }
}
