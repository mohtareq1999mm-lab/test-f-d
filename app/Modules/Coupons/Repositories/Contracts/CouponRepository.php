<?php

namespace App\Modules\Coupons\Repositories\Contracts;

use App\Modules\Coupons\Models\Coupon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CouponRepository
{
    public function findByCode(string $code): ?Coupon;

    /** Re-reads the coupon under a row lock. */
    public function lock(Coupon $coupon): Coupon;

    /**
     * @param  list<string>  $codes
     * @return list<string> the codes that already exist
     */
    public function existingCodes(array $codes): array;

    /**
     * @param  list<string>  $codes
     */
    public function insertCodes(int $batchId, array $codes): void;

    public function paginateForAdmin(?int $partnerId, ?int $batchId, string $status, int $perPage = 50): LengthAwarePaginator;

    /**
     * @return array{total: int, unused: int, reserved: int, used: int, expired: int}
     */
    public function counts(?int $partnerId = null, ?int $batchId = null): array;
}
