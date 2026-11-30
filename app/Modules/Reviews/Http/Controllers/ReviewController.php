<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Models\Ad;
use App\Modules\Reviews\Http\Requests\ReviewStoreRequest;
use App\Modules\Reviews\Http\Requests\ReviewUpdateRequest;
use App\Modules\Reviews\Http\Resources\ReviewResource;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Repositories\Contracts\ReviewRepository;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The reviews a visitor reads are approved ones only. Writing one needs an
 * account and a real contact with the ad.
 */
class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviews,
        private readonly ReviewRepository $repository,
    ) {}

    public function index(Ad $ad): AnonymousResourceCollection
    {
        abort_unless($ad->isVisible(), 404);

        $reviews = $this->repository->approvedForAd($ad->getKey(), 15);

        return ReviewResource::collection($reviews);
    }

    public function store(Ad $ad, ReviewStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $review = $this->reviews->submit($ad, $request->user(), $data);

        return (new ReviewResource($review->load('user')))->response()->setStatusCode(201);
    }

    public function update(Review $review, ReviewUpdateRequest $request): ReviewResource
    {
        $data = $request->validated();

        $review = $this->reviews->update($review, $request->user(), $data);

        return new ReviewResource($review->load('user'));
    }
}
