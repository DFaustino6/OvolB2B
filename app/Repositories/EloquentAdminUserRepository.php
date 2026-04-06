<?php

namespace App\Repositories;

use App\Models\AdminUser;
use App\Repositories\Contracts\AdminUserRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentAdminUserRepository implements AdminUserRepositoryInterface
{
    public function findById(int $id): AdminUser
    {
        return AdminUser::findOrFail($id);
    }

    public function findByUsername(string $username): ?AdminUser
    {
        return AdminUser::where('username', $username)->first();
    }

    public function listAll(int $perPage = 15): LengthAwarePaginator
    {
        return AdminUser::orderBy('last_name')->paginate($perPage);
    }

    public function create(array $data): AdminUser
    {
        return AdminUser::create($data);
    }

    public function update(AdminUser $adminUser, array $data): AdminUser
    {
        $adminUser->update($data);

        return $adminUser->fresh();
    }
}
