<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;

/**
 * A pinned ad stays above the queue instead of taking its turn in it.
 */
class PinAd
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, bool $pinned, ?User $actor = null): Ad
    {
        $old = ['is_pinned' => (bool) $ad->is_pinned];

        $ad->forceFill(['is_pinned' => $pinned])->save();

        $this->audit->record($pinned ? 'ad.pinned' : 'ad.unpinned', $ad, $old, ['is_pinned' => $pinned], $actor);

        return $ad->refresh();
    }
}
