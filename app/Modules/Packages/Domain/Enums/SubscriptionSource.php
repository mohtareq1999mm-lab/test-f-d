<?php

namespace App\Modules\Packages\Domain\Enums;

/**
 * Where a subscription came from: a paid request (Epic 5) or a gift the Admin
 * gave, which carries no payment and no invoice.
 */
enum SubscriptionSource: string
{
    case Payment = 'payment';
    case AdminGift = 'admin_gift';
}
