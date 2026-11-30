<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

class ResumeAd
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, ?User $actor = null): Ad
    {
        if ($ad->status !== AdStatus::Paused) {
            throw ValidationException::withMessages(['ad' => __('ads.only_paused_can_resume')]);
        }

        if ($ad->expires_at !== null && $ad->expires_at->isPast()) {
            $ad->forceFill(['status' => AdStatus::Expired])->save();

            throw ValidationException::withMessages(['ad' => __('ads.ad_expired')]);
        }

        $ad->forceFill(['status' => AdStatus::Live])->save();

        $this->audit->record('ad.resumed', $ad, ['status' => AdStatus::Paused->value], ['status' => AdStatus::Live->value], $actor);

        return $ad->refresh();
    }
}
