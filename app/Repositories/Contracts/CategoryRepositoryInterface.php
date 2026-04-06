<?php

namespace App\Repositories\Contracts;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

interface CategoryRepositoryInterface
{
    /** All categories with their parent loaded, ordered by name. */
    public function listAll(): Collection;

    public function findById(int $id): Category;

    public function create(string $name, ?int $parentId): Category;

    public function update(Category $category, array $data): Category;

    public function delete(Category $category): void;
}
