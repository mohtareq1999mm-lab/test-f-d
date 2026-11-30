<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Review;
use Illuminate\Validation\ValidationException;

/**
 * An edited review goes back to the queue: the words a moderator read are
 * no longer the words on the page.
 *
 * @param  array{ad_rating?:int, advertiser_rating?:int|null, comment?:string|null}  $data
 */
class UpdateReview
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RefreshCounts $refreshCounts,
    ) {}

    public function execute(Review $review, User $user, array $data): Review
    {
        if ((int) $review->user_id !== (int) $user->getKey()) {
            throw ValidationException::withMessages(['review' => __('reviews.not_author')]);
        }

        $old = ['status' => $review->status->value, 'ad_rating' => $review->ad_rating];

        $review->fill($data);
        $review->forceFill([
            'status' => ReviewStatus::Pending,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        $this->refreshCounts->execute($review->ad);

        $this->audit->record('review.updated', $review, $old, [
            'status' => ReviewStatus::Pending->value,
            'ad_rating' => $review->ad_rating,
        ], $user);

        return $review;
    }
}
