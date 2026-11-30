<?php

namespace App\Modules\Reviews\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Http\Requests\Admin\AdminReviewBulkApproveRequest;
use App\Modules\Reviews\Http\Requests\Admin\AdminReviewBulkRejectRequest;
use App\Modules\Reviews\Http\Requests\Admin\AdminReviewIndexRequest;
use App\Modules\Reviews\Http\Requests\Admin\AdminReviewRejectRequest;
use App\Modules\Reviews\Http\Resources\ReviewResource;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The moderation queue for reviews: one by one, or a list of ids at a time.
 */
class AdminReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(AdminReviewIndexRequest $request): AnonymousResourceCollection
    {
        $data = $request->validated();

        $reviews = Review::query()
            ->with('user')
            ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($data['ad_id'] ?? null, fn ($q, $adId) => $q->where('ad_id', $adId))
            ->latest()
            ->paginate(20);

        return ReviewResource::collection($reviews);
    }

    public function approve(Review $review, Request $request): ReviewResource
    {
        $review = $this->reviews->approve($review, $request->user());

        return new ReviewResource($review->load('user'));
    }

    public function reject(Review $review, AdminReviewRejectRequest $request): ReviewResource
    {
        $data = $request->validated();

        $review = $this->reviews->reject($review, $request->user(), $data['reason'] ?? null);

        return new ReviewResource($review->load('user'));
    }

    public function bulkApprove(AdminReviewBulkApproveRequest $request): JsonResponse
    {
        $data = $request->validated();

        $count = $this->reviews->bulkApprove($data['ids'], $request->user());

        return response()->json(['data' => ['approved' => $count]]);
    }

    public function bulkReject(AdminReviewBulkRejectRequest $request): JsonResponse
    {
        $data = $request->validated();

        $count = $this->reviews->bulkReject($data['ids'], $request->user(), $data['reason'] ?? null);

        return response()->json(['data' => ['rejected' => $count]]);
    }
}
