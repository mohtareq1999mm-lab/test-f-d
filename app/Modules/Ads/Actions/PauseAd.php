<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

class PauseAd
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function execute(Ad $ad, ?User $actor = null): Ad
    {
        if ($ad->status !== AdStatus::Live) {
            throw ValidationException::withMessages(['ad' => __('ads.only_live_can_pause')]);
        }

        $ad->forceFill(['status' => AdStatus::Paused])->save();

        $this->audit->record('ad.paused', $ad, ['status' => AdStatus::Live->value], ['status' => AdStatus::Paused->value], $actor);

        return $ad->refresh();
    }
}
