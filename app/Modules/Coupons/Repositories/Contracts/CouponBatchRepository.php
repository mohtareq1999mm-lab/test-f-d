<?php

namespace App\Modules\Coupons\Repositories\Contracts;

use App\Modules\Coupons\Models\CouponBatch;
use Illuminate\Database\Eloquent\Collection;

interface CouponBatchRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): CouponBatch;

    /** Re-reads the batch under a row lock. */
    public function lock(CouponBatch $batch): CouponBatch;

    /**
     * @return Collection<int, CouponBatch>
     */
    public function forAdmin(?int $partnerId = null): Collection;
}
