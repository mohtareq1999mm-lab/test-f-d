<?php

namespace App\Modules\Coupons\Domain\Enums;

/**
 * A reserved use holds one of the code's uses while the payment waits for
 * review; a confirmed one spent it; a released one gave it back.
 */
enum CouponUsageStatus: string
{
    case Reserved = 'reserved';
    case Confirmed = 'confirmed';
    case Released = 'released';
}
