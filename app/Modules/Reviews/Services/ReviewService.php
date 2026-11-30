<?php

namespace App\Modules\Reviews\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Actions\ApproveReview;
use App\Modules\Reviews\Actions\Eligible;
use App\Modules\Reviews\Actions\RefreshCounts;
use App\Modules\Reviews\Actions\RejectReview;
use App\Modules\Reviews\Actions\SubmitReview;
use App\Modules\Reviews\Actions\UpdateReview;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Repositories\Contracts\ReviewRepository;

/**
 * Reviews are earned: a visitor may review an ad only after they showed real
 * interest in it (revealed the number, opened WhatsApp, or pressed call), and
 * only once. Stars count only after a moderator approves them.
 */
class ReviewService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RefreshCounts $refreshCounts,
        private readonly Eligible $eligible,
        private readonly SubmitReview $submitReview,
        private readonly UpdateReview $updateReview,
        private readonly ApproveReview $approveReview,
        private readonly RejectReview $rejectReview,
        private readonly ReviewRepository $reviewRepository,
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
        return $this->bulk($ids, $admin, ReviewStatus::Approved, null);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkReject(array $ids, User $admin, ?string $reason = null): int
    {
        return $this->bulk($ids, $admin, ReviewStatus::Rejected, $reason);
    }

    /**
     * Each review gets its own audit entry, even in a bulk decision, so the log
     * can answer "who decided this one" without reading a batch record.
     *
     * @param  array<int, int|string>  $ids
     */
    private function bulk(array $ids, User $admin, ReviewStatus $to, ?string $reason): int
    {
        $reviews = $this->reviewRepository->pendingByIds($ids);
        $count = 0;

        foreach ($reviews as $review) {
            $review->forceFill([
                'status' => $to,
                'rejection_reason' => $to === ReviewStatus::Rejected ? $reason : null,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ])->save();

            $this->audit->record(
                $to === ReviewStatus::Approved ? 'review.approved' : 'review.rejected',
                $review,
                ['status' => ReviewStatus::Pending->value],
                ['status' => $to->value, 'reason' => $reason, 'bulk' => true],
                $admin,
            );

            $count++;
        }

        foreach ($reviews->pluck('ad_id')->unique() as $adId) {
            $ad = Ad::find($adId);
            if ($ad !== null) {
                $this->refreshCounts($ad);
            }
        }

        return $count;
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
