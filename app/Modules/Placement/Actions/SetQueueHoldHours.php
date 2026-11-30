<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Models\AdQueueEntry;

/**
 * How long this ad holds the first place when its turn comes.
 */
class SetQueueHoldHours
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(AdQueueEntry $entry, int $hours): AdQueueEntry
    {
        $old = ['hold_hours' => $entry->hold_hours];

        $entry->forceFill(['hold_hours' => $hours])->save();

        $this->audit->record('queue.hold_changed', $entry, $old, ['hold_hours' => $hours]);

        return $entry->refresh();
    }
}
