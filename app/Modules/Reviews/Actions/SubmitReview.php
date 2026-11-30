<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Repositories\Contracts\ReviewRepository;
use Illuminate\Validation\ValidationException;

class SubmitReview
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Eligible $eligible,
        private readonly ReviewRepository $reviews,
    ) {}

    public function execute(Ad $ad, User $user, array $data): Review
    {
        if (! $this->eligible->execute($ad, $user)) {
            throw ValidationException::withMessages(['ad' => __('reviews.not_eligible')]);
        }

        $exists = $this->reviews->exists($ad->getKey(), $user->getKey());

        if ($exists) {
            throw ValidationException::withMessages(['ad' => __('reviews.already_reviewed')]);
        }

        $review = $this->reviews->create([
            'ad_id' => $ad->getKey(),
            'user_id' => $user->getKey(),
            'ad_rating' => (int) $data['ad_rating'],
            'advertiser_rating' => $data['advertiser_rating'] ?? null,
            'comment' => $data['comment'] ?? null,
            'status' => ReviewStatus::Pending,
        ]);

        $this->audit->record('review.submitted', $review, [], [
            'ad_id' => $ad->getKey(),
            'ad_rating' => $review->ad_rating,
            'status' => ReviewStatus::Pending->value,
        ], $user);

        return $review;
    }
}
