<?php

namespace App\Modules\Coupons\Actions;

use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Repositories\Contracts\CouponRepository;

/**
 * Generates every code of the batch, skipping any code the platform
 * already holds and drawing a new one in its place.
 */
class GenerateCoupons
{
    /** Codes are inserted in chunks so a thousand of them stay one quick query. */
    private const CHUNK = 500;

    public function __construct(
        private readonly CouponRepository $coupons,
        private readonly Draw $draw,
    ) {}

    public function execute(CouponBatch $batch): int
    {
        $needed = $batch->quantity;
        $made = 0;
        $guard = 0;

        while ($made < $needed && $guard++ < 100) {
            $size = min(self::CHUNK, $needed - $made);
            $codes = $this->draw->execute($batch, $size);

            $taken = $this->coupons->existingCodes($codes);
            $codes = array_values(array_diff($codes, $taken));

            if ($codes === []) {
                continue;
            }

            $this->coupons->insertCodes($batch->getKey(), $codes);

            $made += count($codes);
        }

        return $made;
    }
}
