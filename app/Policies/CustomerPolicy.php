<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Customer;

/**
 * The before() hook grants AdminUsers all permissions.
 * Each ability method must still exist for the Gate to invoke before() —
 * Laravel 12 short-circuits to a deny if the method is not callable on the policy.
 *
 * The stub methods below only run for non-admin users (before() returns null for them).
 * They return false, correctly denying cross-customer access.
 * Add real logic here when customer self-service rules are required
 * (e.g. a customer editing their own profile).
 */
class CustomerPolicy
{
    public function before(mixed $user, string $_ability): ?bool
    {
        if ($user instanceof AdminUser) {
            return true;
        }

        return null;
    }

    public function viewAny(mixed $user): bool
    {
        return false;
    }

    public function view(mixed $user, Customer $customer): bool
    {
        return false;
    }

    public function create(mixed $user): bool
    {
        return false;
    }

    public function update(mixed $user, Customer $customer): bool
    {
        return false;
    }

    public function delete(mixed $user, Customer $customer): bool
    {
        return false;
    }
}
