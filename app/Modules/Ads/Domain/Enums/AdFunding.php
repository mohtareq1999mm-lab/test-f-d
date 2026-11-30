<?php

namespace App\Modules\Ads\Domain\Enums;

/**
 * Where the ad's right to be live comes from: the monthly free allowance, or a
 * package the advertiser bought. A package ad carries the slot it was bought
 * for, which is where its media limits and duration come from (Epic 4).
 */
enum AdFunding: string
{
    case Free = 'free';
    case Package = 'package';
}
