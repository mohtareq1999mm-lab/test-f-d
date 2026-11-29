<?php

namespace App\Modules\Coupons\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The business behind a coupon deal. It has no login: the Admin reports to it
 * outside the platform.
 */
class Partner extends Model
{
    protected $fillable = ['name', 'slug', 'is_active', 'note'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(CouponBatch::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
