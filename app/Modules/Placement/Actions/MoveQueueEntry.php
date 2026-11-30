<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Models\AdQueueEntry;
use App\Modules\Placement\Repositories\Contracts\CategoryQueueRepository;

/**
 * The Admin sets the order himself: the ad takes the position he dropped it in,
 * and its place counts as arranged from now on.
 */
class MoveQueueEntry
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CategoryQueueRepository $repository,
        private readonly RenumberQueue $renumber,
    ) {}

    public function execute(AdQueueEntry $entry, int $position): AdQueueEntry
    {
        $categoryId = (int) $entry->category_id;

        $entries = $this->repository->orderedForCategory($categoryId)->values();
        $entries = $entries->reject(fn (AdQueueEntry $other) => $other->getKey() === $entry->getKey())->values();

        $position = max(1, min($position, $entries->count() + 1));

        $entries->splice($position - 1, 0, [$entry]);

        $old = ['position' => $entry->position];

        foreach ($entries as $index => $queued) {
            $queued->forceFill([
                'position' => $index + 1,
                'arranged' => $queued->getKey() === $entry->getKey() ? true : $queued->arranged,
            ])->save();
        }

        $this->renumber->execute($categoryId);

        $this->audit->record('queue.reordered', $entry, $old, ['position' => $position]);

        return $entry->refresh();
    }
}
