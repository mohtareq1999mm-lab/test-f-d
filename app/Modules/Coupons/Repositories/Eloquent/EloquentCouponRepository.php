<?php

namespace App\Modules\Coupons\Repositories\Eloquent;

use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Repositories\Contracts\CouponRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentCouponRepository implements CouponRepository
{
    public function findByCode(string $code): ?Coupon
    {
        return Coupon::query()->where('code', $code)->first();
    }

    public function lock(Coupon $coupon): Coupon
    {
        return Coupon::query()->lockForUpdate()->findOrFail($coupon->getKey());
    }

    public function existingCodes(array $codes): array
    {
        return Coupon::query()->whereIn('code', $codes)->pluck('code')->all();
    }

    public function insertCodes(int $batchId, array $codes): void
    {
        $now = now();

        Coupon::query()->insert(array_map(fn (string $code) => [
            'coupon_batch_id' => $batchId,
            'code' => $code,
            'created_at' => $now,
            'updated_at' => $now,
        ], $codes));
    }

    public function paginateForAdmin(?int $partnerId, ?int $batchId, string $status, int $perPage = 50): LengthAwarePaginator
    {
        return $this->base($partnerId, $batchId)
            ->with('batch')
            ->when($status !== 'all', fn ($builder) => $builder->status($status))
            ->orderBy('id')
            ->paginate($perPage);
    }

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
