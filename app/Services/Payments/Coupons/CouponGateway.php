<?php

namespace App\Services\Payments\Coupons;

use App\Models\PaymentRequest;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Package;
use Illuminate\Validation\ValidationException;

/**
 * The one door between a purchase request and coupons: Epic 5 calls it on
 * submit, approval and rejection, and knows nothing about how a code is
 * checked or counted.
 */
interface CouponGateway
{
    /**
     * Hold one use of the code for this user and package, or refuse it.
     *
     * @throws ValidationException when the code cannot be used
     */
    public function reserve(string $code, User $user, Package $package, string $price): CouponReservation;

    /**
     * Tie the held use to the request it was taken for.
     */
    public function attach(CouponReservation $reservation, PaymentRequest $request): void;

    public function confirm(CouponReservation $reservation): void;

    public function release(CouponReservation $reservation): void;
}
