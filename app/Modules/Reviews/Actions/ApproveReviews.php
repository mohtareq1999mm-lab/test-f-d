<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;

/**
 * Approving reviews in one go from the moderation queue.
 */
class ApproveReviews
{
    public function __construct(private readonly BulkDecision $decision) {}

    /**
     * @param  array<int, int|string>  $ids
     */
    public function execute(array $ids, User $admin): int
    {
        return $this->decision->execute($ids, $admin, ReviewStatus::Approved);
    }
}
