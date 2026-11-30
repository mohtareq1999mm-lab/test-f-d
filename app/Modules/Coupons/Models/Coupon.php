<?php

namespace App\Modules\Coupons\Models;

use App\Modules\Coupons\Domain\Enums\CouponUsageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One code. Its state is read from its uses, never stored twice: expired comes
 * from the batch dates, used from the confirmed uses, reserved from a use that
 * is waiting for review.
 */
class Coupon extends Model
{
    protected $fillable = ['coupon_batch_id', 'code'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(CouponBatch::class, 'coupon_batch_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function confirmedUses(): int
    {
        return $this->usages()->where('status', CouponUsageStatus::Confirmed)->count();
    }

    public function reservedUses(): int
    {
        return $this->usages()->where('status', CouponUsageStatus::Reserved)->count();
    }

    public function isExpired(): bool
    {
        return $this->batch->ends_at->isPast();
    }

    public function isUsedUp(): bool
    {
        return $this->confirmedUses() >= $this->batch->uses_per_code;
    }

    public function state(): string
    {
        return match (true) {
            $this->isExpired() => 'expired',
            $this->isUsedUp() => 'used',
            $this->reservedUses() > 0 => 'reserved',
            default => 'unused',
        };
    }

    /**
     * Codes whose batch has ended.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereHas('batch', fn (Builder $batch) => $batch->where('ends_at', '<', now()));
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->whereHas('batch', fn (Builder $batch) => $batch->where('ends_at', '>=', now()));
    }

    public function scopeUsedUp(Builder $query): Builder
    {
        return $query->whereRaw(
            '(select count(*) from coupon_usages u where u.coupon_id = coupons.id and u.status = ?) >= '
            .'(select b.uses_per_code from coupon_batches b where b.id = coupons.coupon_batch_id)',
            [CouponUsageStatus::Confirmed->value],
        );
    }

    public function scopeReserved(Builder $query): Builder
    {
        return $query->whereHas('usages', fn (Builder $usage) => $usage->where('status', CouponUsageStatus::Reserved));
    }

    public function scopeUnused(Builder $query): Builder
    {
        return $query->notExpired()
            ->whereDoesntHave('usages', fn (Builder $usage) => $usage->where('status', CouponUsageStatus::Reserved))
            ->whereRaw(
                '(select count(*) from coupon_usages u where u.coupon_id = coupons.id and u.status = ?) < '
                .'(select b.uses_per_code from coupon_batches b where b.id = coupons.coupon_batch_id)',
                [CouponUsageStatus::Confirmed->value],
            );
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'expired' => $query->expired(),
            'used' => $query->notExpired()->usedUp(),
            'reserved' => $query->notExpired()->reserved()->whereRaw(
                '(select count(*) from coupon_usages u where u.coupon_id = coupons.id and u.status = ?) < '
                .'(select b.uses_per_code from coupon_batches b where b.id = coupons.coupon_batch_id)',
                [CouponUsageStatus::Confirmed->value],
            ),
            'unused' => $query->unused(),
            default => $query,
        };
    }
}
