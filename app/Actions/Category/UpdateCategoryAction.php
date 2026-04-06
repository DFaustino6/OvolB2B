<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;

readonly class UpdateCategoryAction
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
    ) {}

    public function handle(Category $category, array $data): Category
    {
        // Normalize parent_id
        if (array_key_exists('parent_id', $data)) {
            $data['parent_id'] = $data['parent_id'] ?: null;
        }

        return $this->categoryRepository->update($category, $data);
    }
}
