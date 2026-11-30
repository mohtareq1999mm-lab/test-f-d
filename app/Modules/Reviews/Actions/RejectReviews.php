<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;

/**
 * Rejecting reviews in one go from the moderation queue, with one reason for
 * the batch.
 */
class RejectReviews
{
    public function __construct(private readonly BulkDecision $decision) {}

    /**
     * @param  array<int, int|string>  $ids
     */
    public function execute(array $ids, User $admin, ?string $reason = null): int
    {
        return $this->decision->execute($ids, $admin, ReviewStatus::Rejected, $reason);
    }
}
