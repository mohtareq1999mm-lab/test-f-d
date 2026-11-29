<?php

namespace App\Modules\Coupons\Services;

use App\Modules\Coupons\Repositories\Contracts\CouponRepository;

/**
 * The numbers the Admin reports to a partner: how many codes are still out
 * there, how many are held, spent or dead. Every count is read from the codes
 * themselves, so it can never drift from them.
 */
class CouponReport
{
    public function __construct(private readonly CouponRepository $coupons) {}

    /**
     * @return array{total: int, unused: int, reserved: int, used: int, expired: int}
     */
    public function counts(?int $partnerId = null, ?int $batchId = null): array
    {
        return $this->coupons->counts($partnerId, $batchId);
    }
}
