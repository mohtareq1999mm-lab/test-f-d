<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Placement\Repositories\Contracts\CategoryQueueRepository;

/**
 * Positions are contiguous per category, and the ad carries its place so a
 * category page can order by one column.
 */
class RenumberQueue
{
    public function __construct(private readonly CategoryQueueRepository $repository) {}

    public function execute(int $categoryId): void
    {
        $entries = $this->repository->orderedForCategory($categoryId);

        foreach ($entries as $index => $entry) {
            $position = $index + 1;

            if ((int) $entry->position !== $position) {
                $entry->forceFill(['position' => $position])->save();
            }

            $this->repository->setQueueRank((int) $entry->ad_id, $position);
        }

        $this->repository->clearQueueRanksExcept($categoryId, $entries->pluck('ad_id')->all());
    }
}
