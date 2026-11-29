<?php

namespace App\Modules\Coupons\Repositories\Eloquent;

use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Repositories\Contracts\CouponBatchRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentCouponBatchRepository implements CouponBatchRepository
{
    public function create(array $attributes): CouponBatch
    {
        return CouponBatch::create($attributes);
    }

    public function lock(CouponBatch $batch): CouponBatch
    {
        return CouponBatch::query()->lockForUpdate()->findOrFail($batch->getKey());
    }

    public function forAdmin(?int $partnerId = null): Collection
    {
        return CouponBatch::query()
            ->with(['partner', 'packages'])
            ->when($partnerId, fn ($query, $id) => $query->where('partner_id', $id))
            ->orderByDesc('id')
            ->get();
    }
}
