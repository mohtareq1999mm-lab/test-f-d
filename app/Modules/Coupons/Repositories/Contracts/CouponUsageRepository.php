<?php

namespace App\Modules\Coupons\Repositories\Contracts;

use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Models\CouponUsage;

interface CouponUsageRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): CouponUsage;

    public function find(int|string $id): ?CouponUsage;

    /** Usages of any code in the batch that are reserved or confirmed. */
    public function heldInBatch(CouponBatch $batch): int;
}
