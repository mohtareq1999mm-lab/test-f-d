<?php

namespace App\Modules\Payments\Domain\Enums;

/**
 * How a payment is made. Manual today: the user pays outside the platform and
 * uploads proof. An online type can be added without touching the request.
 */
enum PaymentMethodType: string
{
    case Manual = 'manual';
}
