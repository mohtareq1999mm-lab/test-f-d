<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\CategoryFieldResource;
use App\Modules\Catalog\Http\Resources\CategoryResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Repositories\Contracts\CategoryRepository;
use App\Modules\Catalog\Support\CategoryFieldResolver;
use Illuminate\Http\JsonResponse;

/**
 * What the web client reads without being an admin: the visible tree, and the
 * form a category asks for.
 */
class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryFieldResolver $fields,
        private readonly CategoryRepository $repository,
    ) {}

    public function index(): JsonResponse
    {
        $categories = $this->repository->visibleTree();

        return response()->json(['data' => CategoryResource::collection($categories)]);
    }

    public function form(Category $category): JsonResponse
    {
        $fields = $this->fields->forCategory($category);

        return response()->json([
            'data' => [
                'category' => new CategoryResource($category),
                'fields' => CategoryFieldResource::collection($fields),
            ],
        ]);
    }
}
