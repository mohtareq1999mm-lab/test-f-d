<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\Admin\CategoryReorderRequest;
use App\Modules\Catalog\Http\Requests\Admin\CategoryStoreRequest;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Repositories\Contracts\CategoryRepository;
use App\Modules\Catalog\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categories,
        private readonly CategoryRepository $repository,
    ) {}

    public function index(): JsonResponse
    {
        $categories = $this->repository->adminTree();

        return response()->json(['data' => CategoryResource::collection($categories)]);
    }

    public function store(CategoryStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $category = $this->categories->create($data, $request->user());

        return response()->json(['data' => new CategoryResource($category->load('childrenRecursive'))], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'array'],
            'name.ar' => ['required_with:name', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:120', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category->id)],
            'parent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')],
            'is_hidden' => ['sometimes', 'boolean'],
        ]);

        $updated = $this->categories->update($category, $data, $request->user());

        return response()->json(['data' => new CategoryResource($updated->load('childrenRecursive'))]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->categories->delete($category, $request->user());

        return response()->json(['message' => __('admin.category_deleted')]);
    }

    public function reorder(CategoryReorderRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->categories->reorder($data['parent_id'] ?? null, $data['ids'], $request->user());

        return response()->json(['message' => __('admin.category_reordered')]);
    }
}
