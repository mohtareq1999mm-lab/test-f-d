<?php

namespace App\Modules\Reviews\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Reviews\Actions\ApproveReview;
use App\Modules\Reviews\Actions\ApproveReviews;
use App\Modules\Reviews\Actions\Eligible;
use App\Modules\Reviews\Actions\RefreshCounts;
use App\Modules\Reviews\Actions\RejectReview;
use App\Modules\Reviews\Actions\RejectReviews;
use App\Modules\Reviews\Actions\SubmitReview;
use App\Modules\Reviews\Actions\UpdateReview;
use App\Modules\Reviews\Models\Review;

/**
 * Reviews are earned: a visitor may review an ad only after they showed real
 * interest in it (revealed the number, opened WhatsApp, or pressed call), and
 * only once. Stars count only after a moderator approves them.
 */
class ReviewService
{
    public function __construct(
        private readonly RefreshCounts $refreshCounts,
        private readonly Eligible $eligible,
        private readonly SubmitReview $submitReview,
        private readonly UpdateReview $updateReview,
        private readonly ApproveReview $approveReview,
        private readonly RejectReview $rejectReview,
        private readonly ApproveReviews $approveReviews,
        private readonly RejectReviews $rejectReviews,
    ) {}

    public function eligible(Ad $ad, User $user): bool
    {
        return $this->eligible->execute($ad, $user);
    }

    /**
     * @param  array{ad_rating:int, advertiser_rating?:int|null, comment?:string|null}  $data
     */
    public function submit(Ad $ad, User $user, array $data): Review
    {
        return $this->submitReview->execute($ad, $user, $data);
    }

    /**
     * An edited review goes back to the queue: the words a moderator read are
     * no longer the words on the page.
     *
     * @param  array{ad_rating?:int, advertiser_rating?:int|null, comment?:string|null}  $data
     */
    public function update(Review $review, User $user, array $data): Review
    {
        return $this->updateReview->execute($review, $user, $data);
    }

    public function approve(Review $review, User $admin): Review
    {
        return $this->approveReview->execute($review, $admin);
    }

    public function reject(Review $review, User $admin, ?string $reason = null): Review
    {
        return $this->rejectReview->execute($review, $admin, $reason);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkApprove(array $ids, User $admin): int
    {
        return $this->approveReviews->execute($ids, $admin);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkReject(array $ids, User $admin, ?string $reason = null): int
    {
        return $this->rejectReviews->execute($ids, $admin, $reason);
    }

    /**
     * Rebuild the ad's counters from the approved reviews, and the advertiser's
     * average from all approved reviews on all their ads.
     */
    public function refreshCounts(?Ad $ad): void
    {
        $this->refreshCounts->execute($ad);
    }
}
