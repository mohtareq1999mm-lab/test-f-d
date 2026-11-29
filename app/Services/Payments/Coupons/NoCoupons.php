<?php

namespace App\Services\Payments\Coupons;

use App\Models\Package;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Until Epic 6 ships coupons there is nothing to check a code against, so a
 * code is refused instead of being accepted without a discount: a user who
 * typed a code must never be charged full price quietly.
 */
class NoCoupons implements CouponGateway
{
    public function reserve(string $code, User $user, Package $package, string $price): CouponReservation
    {
        throw ValidationException::withMessages([
            'coupon_code' => __('payments.coupon_unavailable'),
        ]);
    }

    public function confirm(CouponReservation $reservation): void {}

    public function release(CouponReservation $reservation): void {}
}
