<?php

namespace App\Modules\Coupons\Domain\Enums;

/**
 * A coupon is a percentage of the price or a fixed amount off it.
 */
enum DiscountType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    /**
     * The discount a code gives on a price, never more than the price itself.
     */
    public function discountFor(string $value, string $price): string
    {
        $price = (float) $price;
        $value = (float) $value;

        $discount = $this === self::Percent
            ? round($price * $value / 100, 2)
            : $value;

        return number_format(min($discount, $price), 2, '.', '');
    }
}
