<?php

namespace App\Modules\Ads\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Enums\AdStatus;
use App\Modules\Ads\Http\Resources\AdminAdResource;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Services\AdService;
use App\Modules\Catalog\Models\Category;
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
    public function __construct(private readonly AdService $ads) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(array_column(AdStatus::cases(), 'value'))],
            'pending_edits' => ['sometimes', 'boolean'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'q' => ['sometimes', 'string', 'max:120'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Ad::query()->with(['user', 'category', 'location', 'approvedContent', 'pendingContent']);

        if ($request->boolean('pending_edits')) {
            // The queue also carries ads whose owner sent an edit: the live ad
            // stays up while the new version waits here.
            $query->whereHas('pendingContent');
        } elseif (isset($data['status'])) {
            $query->where('status', $data['status']);
        } else {
            $query->where('status', AdStatus::Pending);
        }

        if (isset($data['category_id'])) {
            $category = Category::query()->findOrFail($data['category_id']);
            $query->whereIn('category_id', array_merge([$category->getKey()], $category->descendantIds()));
        }

        if (isset($data['q'])) {
            $term = '%'.$data['q'].'%';

            $query->whereHas('contents', fn ($content) => $content
                ->where('title->ar', 'like', $term)
                ->orWhere('title->en', 'like', $term));
        }

        $ads = $query->orderBy('id')->paginate($data['per_page'] ?? 20);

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

    public function reject(Request $request, Ad $ad): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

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

        $moved = $this->ads->moveCategory($ad, Category::query()->findOrFail($data['category_id']), $request->user());

        return response()->json([
            'data' => new AdminAdResource($moved->load(['user', 'category', 'location', 'approvedContent', 'pendingContent'])),
            'message' => __('ads.category_moved'),
        ]);
    }

    public function suspend(Request $request, Ad $ad): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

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
