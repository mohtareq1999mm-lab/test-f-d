<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Review;
use Illuminate\Validation\ValidationException;

class RejectReview
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RefreshCounts $refreshCounts,
    ) {}

    public function execute(Review $review, User $admin, ?string $reason = null): Review
    {
        if (! $review->isPending()) {
            throw ValidationException::withMessages(['review' => __('reviews.not_pending')]);
        }

        $review->forceFill([
            'status' => ReviewStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
        ])->save();

        $this->refreshCounts->execute($review->ad);

        $this->audit->record('review.rejected', $review, ['status' => ReviewStatus::Pending->value], [
            'status' => ReviewStatus::Rejected->value,
            'reason' => $reason,
        ], $admin);

        return $review;
    }
}
