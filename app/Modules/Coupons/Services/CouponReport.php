<?php

namespace App\Modules\Coupons\Services;

use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Models\CouponBatch;
use Illuminate\Database\Eloquent\Builder;

/**
 * The numbers the Admin reports to a partner: how many codes are still out
 * there, how many are held, spent or dead. Every count is read from the codes
 * themselves, so it can never drift from them.
 */
class CouponReport
{
    /**
     * @return array{total: int, unused: int, reserved: int, used: int, expired: int}
     */
    public function counts(?int $partnerId = null, ?int $batchId = null): array
    {
        return [
            'total' => $this->base($partnerId, $batchId)->count(),
            'unused' => $this->base($partnerId, $batchId)->unused()->count(),
            'reserved' => $this->base($partnerId, $batchId)->status('reserved')->count(),
            'used' => $this->base($partnerId, $batchId)->status('used')->count(),
            'expired' => $this->base($partnerId, $batchId)->status('expired')->count(),
        ];
    }

    private function base(?int $partnerId, ?int $batchId): Builder
    {
        return Coupon::query()
            ->when($batchId !== null, fn ($query) => $query->where('coupon_batch_id', $batchId))
            ->when($partnerId !== null && $batchId === null, fn ($query) => $query->whereIn(
                'coupon_batch_id',
                CouponBatch::query()->where('partner_id', $partnerId)->select('id'),
            ));
    }
}
