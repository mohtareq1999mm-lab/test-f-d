<?php

namespace App\Modules\Coupons\Models;

use App\Modules\Core\Models\User;
use App\Modules\Coupons\Domain\Enums\CouponUsageStatus;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One use of a code: who used it, on which payment request, and where it
 * stands.
 */
class CouponUsage extends Model
{
    protected $fillable = [
        'coupon_id', 'user_id', 'payment_request_id', 'status',
        'discount_amount', 'confirmed_at', 'released_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => CouponUsageStatus::class,
            'discount_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class);
    }
}
