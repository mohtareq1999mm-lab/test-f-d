<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Reviews\Repositories\Contracts\ReviewRepository;

class Eligible
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    public function execute(Ad $ad, User $user): bool
    {
        if ((int) $ad->user_id === (int) $user->getKey()) {
            return false;
        }

        return $this->reviews->hasContacted($ad->getKey(), $user->getKey());
    }
}
