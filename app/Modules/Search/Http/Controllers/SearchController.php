<?php

namespace App\Modules\Search\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Http\Resources\AdCardResource;
use App\Modules\Catalog\Models\Category;
use App\Modules\Search\Http\Requests\SearchFiltersRequest;
use App\Modules\Search\Http\Requests\SearchIndexRequest;
use App\Modules\Search\Repositories\Contracts\SearchRepository;
use App\Modules\Search\Services\AdSearchService;
use Illuminate\Http\JsonResponse;

/**
 * Finding ads by a word, by the category's filters, and in the order the page
 * needs. No account is required: a visitor sees only live ads.
 */
class SearchController extends Controller
{
    public function __construct(
        private readonly AdSearchService $search,
        private readonly SearchRepository $repository,
    ) {}

    public function index(SearchIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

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
    public function filters(SearchFiltersRequest $request): JsonResponse
    {
        $data = $request->validated();

        $category = isset($data['category_id']) ? $this->repository->findCategory($data['category_id']) : null;

        return response()->json([
            'data' => [
                'category_id' => $category?->getKey(),
                'fields' => $this->search->filtersFor($category),
                'sorts' => AdSearchService::SORTS,
            ],
        ]);
    }
}
