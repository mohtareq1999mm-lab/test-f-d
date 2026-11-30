<?php

namespace App\Modules\Coupons\Actions;

use App\Modules\Coupons\Models\CouponBatch;

/**
 * @return array<int, string>
 */
class Draw
{
    public function execute(CouponBatch $batch, int $size): array
    {
        $ceiling = (10 ** $batch->digits) - 1;
        $codes = [];

        while (count($codes) < $size) {
            $digits = str_pad((string) random_int(0, $ceiling), $batch->digits, '0', STR_PAD_LEFT);
            $codes[$batch->prefix.$digits] = true;
        }

        return array_keys($codes);
    }
}
