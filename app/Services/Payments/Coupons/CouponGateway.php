<?php

namespace App\Services\Payments\Coupons;

use App\Models\Package;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * The one door between a purchase request and coupons. Epic 5 calls it three
 * times (reserve on submit, confirm on approval, release on rejection); Epic 6
 * brings the coupon tables and plugs its own implementation in here, so nothing
 * in the payment flow changes when it arrives.
 */
interface CouponGateway
{
    /**
     * Hold one use of the code for this user and package, or refuse it.
     *
     * @throws ValidationException when the code cannot be used
     */
    public function reserve(string $code, User $user, Package $package, string $price): CouponReservation;

    public function confirm(CouponReservation $reservation): void;

    public function release(CouponReservation $reservation): void;
}
