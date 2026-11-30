<?php

namespace App\Modules\Ads\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Http\Requests\Admin\AdIndexRequest;
use App\Modules\Ads\Http\Requests\Admin\AdRejectRequest;
use App\Modules\Ads\Http\Requests\Admin\AdSuspendRequest;
use App\Modules\Ads\Http\Resources\AdminAdResource;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Ads\Services\AdService;
use App\Modules\Catalog\Repositories\Contracts\CategoryRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The review queue and the Admin's hand on a live ad: approve, reject with a
 * reason, move to the right category, suspend, reinstate. Every one of them is
 * audited and the owner is told.
 */
class AdController extends Controller
{
    public function __construct(
        private readonly AdService $ads,
        private readonly AdRepository $repository,
        private readonly CategoryRepository $categories,
    ) {}

    public function index(AdIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $categoryIds = null;

        if (isset($data['category_id'])) {
            $category = $this->categories->findOrFail($data['category_id']);
            $categoryIds = array_merge([$category->getKey()], $category->descendantIds());
        }

        $ads = $this->repository->paginateForAdmin(
            [
                'status' => $data['status'] ?? null,
                'pending_edits' => $request->boolean('pending_edits'),
                'category_ids' => $categoryIds,
                'q' => $data['q'] ?? null,
            ],
            (int) ($data['per_page'] ?? 20),
        );

        return response()->json([
            'data' => AdminAdResource::collection($ads->items()),
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total(),
            ],
        ]);
    }

    public function approve(Request $request, Ad $ad): JsonResponse
    {
        $approved = $this->ads->approve($ad, $request->user());

        return response()->json([
            'data' => new AdminAdResource($approved->load(['user', 'category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.approved'),
        ]);
    }

    public function reject(AdRejectRequest $request, Ad $ad): JsonResponse
    {
        $data = $request->validated();

        $rejected = $this->ads->reject($ad, $request->user(), $data['reason']);

        return response()->json([
            'data' => new AdminAdResource($rejected->load(['user', 'category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.rejected'),
        ]);
    }

    public function moveCategory(Request $request, Ad $ad): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_hidden', false)],
        ]);

        $moved = $this->ads->moveCategory($ad, $this->categories->findOrFail($data['category_id']), $request->user());

        return response()->json([
            'data' => new AdminAdResource($moved->load(['user', 'category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.category_moved'),
        ]);
    }

    public function suspend(AdSuspendRequest $request, Ad $ad): JsonResponse
    {
        $data = $request->validated();

        $suspended = $this->ads->suspend($ad, $data['reason'], $request->user());

        return response()->json([
            'data' => new AdminAdResource($suspended->load(['user', 'category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.suspended'),
        ]);
    }

    public function reinstate(Request $request, Ad $ad): JsonResponse
    {
        $reinstated = $this->ads->reinstate($ad, $request->user());

        return response()->json([
            'data' => new AdminAdResource($reinstated->load(['user', 'category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.reinstated'),
        ]);
    }
}
