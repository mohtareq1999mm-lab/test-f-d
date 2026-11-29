<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Models\Ad;
use App\Modules\Reviews\Http\Resources\ReviewResource;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The reviews a visitor reads are approved ones only. Writing one needs an
 * account and a real contact with the ad.
 */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Ad $ad): AnonymousResourceCollection
    {
        abort_unless($ad->isVisible(), 404);

        $reviews = Review::query()
            ->with('user')
            ->where('ad_id', $ad->getKey())
            ->where('status', 'approved')
            ->latest()
            ->paginate(15);

        return ReviewResource::collection($reviews);
    }

    public function store(Ad $ad, Request $request): JsonResponse
    {
        $data = $request->validate([
            'ad_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'advertiser_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = $this->reviews->submit($ad, $request->user(), $data);

        return (new ReviewResource($review->load('user')))->response()->setStatusCode(201);
    }

    public function update(Review $review, Request $request): ReviewResource
    {
        $data = $request->validate([
            'ad_rating' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'advertiser_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = $this->reviews->update($review, $request->user(), $data);

        return new ReviewResource($review->load('user'));
    }
}
