<?php

namespace App\Repositories\Contracts;

use App\Models\AdminUser;
use Illuminate\Pagination\LengthAwarePaginator;

interface AdminUserRepositoryInterface
{
    public function findById(int $id): AdminUser;

    public function findByUsername(string $username): ?AdminUser;

    public function listAll(int $perPage = 15): LengthAwarePaginator;

    public function create(array $data): AdminUser;

    public function update(AdminUser $adminUser, array $data): AdminUser;
}
