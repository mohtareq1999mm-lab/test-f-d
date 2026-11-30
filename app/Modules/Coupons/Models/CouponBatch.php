<?php

namespace App\Modules\Coupons\Models;

use App\Modules\Coupons\Domain\Enums\DiscountType;
use App\Modules\Packages\Models\Package;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One deal: a partner, a quantity of codes, the discount, the dates, the
 * limits, and the packages the codes apply to. No packages means every package.
 */
class CouponBatch extends Model
{
    protected $fillable = [
        'partner_id', 'name', 'quantity', 'prefix', 'digits', 'discount_type',
        'discount_value', 'starts_at', 'ends_at', 'total_uses', 'uses_per_code',
        'uses_per_user', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'discount_type' => DiscountType::class,
            'discount_value' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'quantity' => 'integer',
            'digits' => 'integer',
            'total_uses' => 'integer',
            'uses_per_code' => 'integer',
            'uses_per_user' => 'integer',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'coupon_batch_package');
    }

    public function appliesTo(Package $package): bool
    {
        $ids = $this->packages->pluck('id')->all();

        return $ids === [] || in_array($package->getKey(), $ids, true);
    }

    public function isRunning(?int $timestamp = null): bool
    {
        $at = $timestamp ?? now()->getTimestamp();

        return $this->starts_at->getTimestamp() <= $at && $this->ends_at->getTimestamp() >= $at;
    }

    public function discountFor(string $price): string
    {
        return $this->discount_type->discountFor((string) $this->discount_value, $price);
    }
}
