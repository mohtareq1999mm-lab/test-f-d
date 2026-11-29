<?php

namespace App\Modules\Search\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Http\Resources\AdCardResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Search\Services\AdSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Finding ads by a word, by the category's filters, and in the order the page
 * needs. No account is required: a visitor sees only live ads.
 */
class SearchController extends Controller
{
    public function __construct(private readonly AdSearchService $search) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'filters' => ['nullable', 'array'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', AdSearchService::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $ads = $this->search->paginate($data);

        return response()->json([
            'data' => AdCardResource::collection($ads->items()),
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total(),
                'sort' => $data['sort'] ?? ($data['q'] ?? null ? 'relevance' : 'category'),
            ],
        ]);
    }

    /**
     * The filter panel: what this category lets a visitor narrow by.
     */
    public function filters(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $category = isset($data['category_id']) ? Category::query()->findOrFail($data['category_id']) : null;

        return response()->json([
            'data' => [
                'category_id' => $category?->getKey(),
                'fields' => $this->search->filtersFor($category),
                'sorts' => AdSearchService::SORTS,
            ],
        ]);
    }
}
