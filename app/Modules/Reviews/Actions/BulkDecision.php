<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Repositories\Contracts\ReviewRepository;

/**
 * The loop a bulk moderation decision runs: one status for every pending
 * review in the list, an audit entry each (so the log can answer "who decided
 * this one" without reading a batch record), and the counters rebuilt once per
 * ad, not once per review.
 */
class BulkDecision
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RefreshCounts $refreshCounts,
        private readonly ReviewRepository $reviewRepository,
    ) {}

    /**
     * @param  array<int, int|string>  $ids
     */
    public function execute(array $ids, User $admin, ReviewStatus $to, ?string $reason = null): int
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
                $this->refreshCounts->execute($ad);
            }
        }

        return $count;
    }
}
