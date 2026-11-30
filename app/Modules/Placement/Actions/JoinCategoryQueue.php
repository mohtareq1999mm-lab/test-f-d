<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Models\AdQueueEntry;
use App\Modules\Placement\Repositories\Contracts\CategoryQueueRepository;

/**
 * A new ad enters first among the automatic ads: right after the ones the Admin
 * arranged, and ahead of the ads already waiting their turn.
 */
class JoinCategoryQueue
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CategoryQueueRepository $repository,
        private readonly RenumberQueue $renumber,
    ) {}

    public function execute(Ad $ad): AdQueueEntry
    {
        $categoryId = (int) $ad->category_id;

        $position = $this->repository->arrangedMaxPosition($categoryId) + 1;

        $this->repository->shiftFrom($categoryId, $position);

        $entry = $this->repository->createEntry([
            'category_id' => $categoryId,
            'ad_id' => $ad->getKey(),
            'position' => $position,
            'hold_hours' => null,
            'arranged' => false,
        ]);

        $this->renumber->execute($categoryId);

        $this->audit->record('queue.entered', $entry, [], ['ad_id' => $ad->getKey(), 'category_id' => $categoryId]);

        return $entry->refresh();
    }
}
