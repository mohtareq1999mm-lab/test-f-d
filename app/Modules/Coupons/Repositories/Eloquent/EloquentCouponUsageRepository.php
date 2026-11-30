<?php

namespace App\Modules\Coupons\Repositories\Eloquent;

use App\Modules\Coupons\Domain\Enums\CouponUsageStatus;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Models\CouponUsage;
use App\Modules\Coupons\Repositories\Contracts\CouponUsageRepository;

class EloquentCouponUsageRepository implements CouponUsageRepository
{
    public function create(array $attributes): CouponUsage
    {
        return CouponUsage::create($attributes);
    }

    public function find(int|string $id): ?CouponUsage
    {
        return CouponUsage::query()->find($id);
    }

    public function heldInBatch(CouponBatch $batch): int
    {
        return CouponUsage::query()
            ->whereIn('coupon_id', $batch->coupons()->select('id'))
            ->whereIn('status', [CouponUsageStatus::Reserved, CouponUsageStatus::Confirmed])
            ->count();
    }
}
