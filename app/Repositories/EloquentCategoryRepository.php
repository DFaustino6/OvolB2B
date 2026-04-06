<?php

namespace App\Repositories;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function listAll(): Collection
    {
        return Category::with('parent')->orderBy('name')->get();
    }

    public function findById(int $id): Category
    {
        return Category::with(['parent', 'children'])->findOrFail($id);
    }

    public function create(string $name, ?int $parentId): Category
    {
        $category = Category::create([
            'name'      => $name,
            'parent_id' => $parentId,
            'path'      => '',
        ]);

        $path = $parentId
            ? Category::findOrFail($parentId)->path . '/' . $category->entity_id
            : (string) $category->entity_id;

        $category->update(['path' => $path]);

        return $category->load('parent');
    }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->load('parent');
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }
}
