<?php

namespace App\Modules\Packages\Domain\Enums;

/**
 * Approved means paid for but not started: the clock starts when the first ad
 * under the subscription goes live. Ended is final and stops every ad under it.
 */
enum SubscriptionStatus: string
{
    case Approved = 'approved';
    case Active = 'active';
    case Ended = 'ended';

    public function isRunning(): bool
    {
        return $this === self::Active;
    }

    public function canTakeAds(): bool
    {
        return $this === self::Approved || $this === self::Active;
    }
}
