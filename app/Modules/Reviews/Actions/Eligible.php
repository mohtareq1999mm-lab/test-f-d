<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Core\Models\User;

class Eligible
{
    public function execute(Ad $ad, User $user): bool
    {
        if ((int) $ad->user_id === (int) $user->getKey()) {
            return false;
        }

        return AdContactEvent::query()
            ->where('ad_id', $ad->getKey())
            ->where('user_id', $user->getKey())
            ->exists();
    }
}
