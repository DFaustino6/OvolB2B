<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;

readonly class CreateCategoryAction
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
    ) {}

    public function handle(string $name, ?int $parentId): Category
    {
        return $this->categoryRepository->create($name, $parentId);
    }
}
