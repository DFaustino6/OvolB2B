<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Company;

/**
 * The before() hook grants AdminUsers all permissions.
 * Each ability method must still exist for the Gate to invoke before() —
 * Laravel 12 short-circuits to a deny if the method is not callable on the policy.
 *
 * The stub methods below only run for non-admin users (before() returns null for them).
 * They return false, correctly denying customer-level access to company management.
 * Add real logic here when self-service company rules are required.
 */
class CompanyPolicy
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

    public function view(mixed $user, Company $company): bool
    {
        return false;
    }

    public function create(mixed $user): bool
    {
        return false;
    }

    public function update(mixed $user, Company $company): bool
    {
        return false;
    }

    public function delete(mixed $user, Company $company): bool
    {
        return false;
    }
}
