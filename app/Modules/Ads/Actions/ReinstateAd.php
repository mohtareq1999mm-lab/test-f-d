<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Notifications\AdReinstated;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

class ReinstateAd
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, User $admin): Ad
    {
        if ($ad->status !== AdStatus::Suspended) {
            throw ValidationException::withMessages(['ad' => __('ads.not_suspended')]);
        }

        $expired = $ad->expires_at !== null && $ad->expires_at->isPast();

        $ad->forceFill([
            'status' => $expired ? AdStatus::Expired : AdStatus::Live,
            'suspension_reason' => null,
        ])->save();

        $this->audit->record('ad.reinstated', $ad, ['status' => AdStatus::Suspended->value], [
            'status' => $ad->status->value,
        ], $admin);

        $ad->user->notify(new AdReinstated($ad));

        return $ad->refresh();
    }
}
