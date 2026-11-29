<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->with('childrenRecursive')
            ->orderBy('position')
            ->get();

        return response()->json(['data' => CategoryResource::collection($categories)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'array'],
            'name.ar' => ['required', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('categories', 'slug')],
            'is_hidden' => ['sometimes', 'boolean'],
        ]);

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

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('categories', 'id')],
        ]);

        $this->categories->reorder($data['parent_id'] ?? null, $data['ids'], $request->user());

        return response()->json(['message' => __('admin.category_reordered')]);
    }
}
