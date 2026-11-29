<?php

namespace App\Modules\Payments\Services\Coupons;

use App\Modules\Payments\Models\PaymentRequest;

/**
 * One use of a coupon, held for a pending request. The reference is whatever
 * the coupon system needs to find the reservation again; Epic 5 stores it and
 * hands it back on approval or rejection.
 */
final class CouponReservation
{
    public function __construct(
        public readonly string $code,
        public readonly string $discount,
        public readonly ?string $reference = null,
    ) {}

    public static function fromRequest(PaymentRequest $request): ?self
    {
        if ($request->coupon_code === null || $request->coupon_code === '') {
            return null;
        }

        return new self(
            $request->coupon_code,
            (string) $request->discount_amount,
            $request->coupon_reference,
        );
    }
}
