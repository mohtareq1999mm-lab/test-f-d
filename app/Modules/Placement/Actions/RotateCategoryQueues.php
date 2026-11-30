<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\SettingService;
use App\Modules\Placement\Models\AdQueueEntry;
use App\Modules\Placement\Repositories\Contracts\CategoryQueueRepository;

/**
 * One turn of the clock: the head of each queue that used up its hours goes to
 * the end and the next ad takes the first place. Running it twice in a row does
 * nothing the second time, because the new head already holds the place until a
 * future hour.
 */
class RotateCategoryQueues
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SettingService $settings,
        private readonly CategoryQueueRepository $repository,
        private readonly RenumberQueue $renumber,
    ) {}

    public function execute(): int
    {
        $rotated = 0;

        foreach ($this->repository->categoryIds() as $categoryId) {
            $categoryId = (int) $categoryId;

            $entries = $this->repository->orderedForCategory($categoryId);

            $visible = $this->repository->visibleIdsAmong($entries->pluck('ad_id')->all());
            $entries = $entries->filter(fn (AdQueueEntry $entry) => in_array($entry->ad_id, $visible, true))->values();

            $head = $entries->first();

            if ($head === null) {
                continue;
            }

            $hours = $this->hoursFor($head);

            if ($head->holds_until === null) {
                $head->forceFill(['holds_until' => now()->addHours($hours)])->save();

                continue;
            }

            if ($head->holds_until->isFuture()) {
                continue;
            }

            $end = $this->repository->maxPosition($categoryId);

            $head->forceFill(['position' => $end + 1, 'holds_until' => null])->save();

            $this->renumber->execute($categoryId);

            $next = $this->repository->head($categoryId);

            if ($next !== null) {
                $next->forceFill(['holds_until' => now()->addHours($this->hoursFor($next))])->save();
            }

            $rotated++;

            $this->audit->record('queue.rotated', $head, ['position' => $head->position], [
                'category_id' => $categoryId,
                'ad_id' => $head->ad_id,
                'next_ad_id' => $next?->ad_id,
            ]);
        }

        return $rotated;
    }

    private function hoursFor(AdQueueEntry $entry): int
    {
        $hours = (int) ($entry->hold_hours ?? $this->settings->get('placement.category_top_hours', 24));

        return max(1, $hours);
    }
}
