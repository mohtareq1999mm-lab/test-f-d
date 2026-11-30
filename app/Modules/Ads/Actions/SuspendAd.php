<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Notifications\AdSuspended;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;

class SuspendAd
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, string $reason, User $admin): Ad
    {
        $old = ['status' => $ad->status->value];

        $ad->forceFill([
            'status' => AdStatus::Suspended,
            'suspension_reason' => $reason,
        ])->save();

        $this->audit->record('ad.suspended', $ad, $old, [
            'status' => AdStatus::Suspended->value,
            'reason' => $reason,
        ], $admin);

        $ad->user->notify(new AdSuspended($ad, $reason));

        return $ad->refresh();
    }
}
