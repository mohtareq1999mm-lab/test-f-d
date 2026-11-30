<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Review;
use Illuminate\Validation\ValidationException;

class ApproveReview
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly RefreshCounts $refreshCounts,
    ) {}

    public function execute(Review $review, User $admin): Review
    {
        if (! $review->isPending()) {
            throw ValidationException::withMessages(['review' => __('reviews.not_pending')]);
        }

        $review->forceFill([
            'status' => ReviewStatus::Approved,
            'rejection_reason' => null,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
        ])->save();

        $this->refreshCounts->execute($review->ad);

        $this->audit->record('review.approved', $review, ['status' => ReviewStatus::Pending->value], [
            'status' => ReviewStatus::Approved->value,
        ], $admin);

        return $review;
    }
}
