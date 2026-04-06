<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Category\CreateCategoryAction;
use App\Actions\Category\UpdateCategoryAction;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Http\Request;

class AdminCategoryController extends Controller
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly CreateCategoryAction        $createCategoryAction,
        private readonly UpdateCategoryAction        $updateCategoryAction,
    ) {}

    public function index()
    {
        return response()->json(
            $this->categoryRepository->listAll()->map(fn($c) => $this->format($c))
        );
    }

    public function show(int $id)
    {
        return response()->json([
            'data' => $this->format($this->categoryRepository->findById($id)),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'parent_id' => 'nullable|integer|exists:categories,entity_id',
        ]);

        $category = $this->createCategoryAction->handle(
            name:     $request->name,
            parentId: $request->parent_id ?: null,
        );

        return response()->json(['data' => $this->format($category)], 201);
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'name'      => 'sometimes|string|max:255',
            'parent_id' => 'nullable|integer|exists:categories,entity_id',
        ]);

        $category = $this->categoryRepository->findById($id);

        $updated = $this->updateCategoryAction->handle(
            category: $category,
            data:     $request->only(['name', 'parent_id']),
        );

        return response()->json(['data' => $this->format($updated)]);
    }

    public function destroy(int $id)
    {
        $this->categoryRepository->delete(
            $this->categoryRepository->findById($id)
        );

        return response()->json(null, 204);
    }

    private function format(\App\Models\Category $c): array
    {
        return [
            'id'        => $c->entity_id,
            'name'      => $c->name,
            'parent_id' => $c->parent_id,
            'parent'    => $c->parent
                ? ['id' => $c->parent->entity_id, 'name' => $c->parent->name]
                : null,
        ];
    }
}
