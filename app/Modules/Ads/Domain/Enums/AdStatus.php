<?php

namespace App\Modules\Ads\Domain\Enums;

/**
 * An ad is always in exactly one of these states. `deleted` is not here: a
 * deleted ad is soft deleted and gone from every state the platform reasons
 * about, and it is purged a month later.
 */
enum AdStatus: string
{
    case Pending = 'pending';
    case Live = 'live';
    case Paused = 'paused';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Suspended = 'suspended';

    public function isVisible(): bool
    {
        return $this === self::Live;
    }

    /**
     * States an owner can edit and send again without buying anything new.
     *
     * @return array<int, self>
     */
    public static function editable(): array
    {
        return [self::Pending, self::Live, self::Paused, self::Rejected, self::Expired, self::Suspended];
    }
}
