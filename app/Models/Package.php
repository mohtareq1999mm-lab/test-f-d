<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A package is a counter plus rights: how many ads, for how long, what those
 * ads may do, and which restricted categories they unlock.
 */
class Package extends Model
{
    protected $fillable = [
        'name', 'slug', 'price', 'ads_count', 'period_days', 'home_ads_count',
        'top_of_category', 'related_ads', 'is_active', 'is_free', 'auto_grant', 'position',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'price' => 'decimal:2',
            'ads_count' => 'integer',
            'period_days' => 'integer',
            'home_ads_count' => 'integer',
            'top_of_category' => 'boolean',
            'related_ads' => 'boolean',
            'is_active' => 'boolean',
            'is_free' => 'boolean',
            'auto_grant' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function slots(): HasMany
    {
        return $this->hasMany(PackageSlot::class)->orderBy('position');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'package_category');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function grants(): HasMany
    {
        return $this->hasMany(PackageGrant::class);
    }

    /**
     * Whether this package opens the given category: it must list the category
     * itself or one of its ancestors (the tree is open depth).
     */
    public function unlocks(Category $category): bool
    {
        $unlocked = $this->categories->pluck('id')->all();

        if ($unlocked === []) {
            return false;
        }

        $node = $category;

        while ($node !== null) {
            if (in_array($node->getKey(), $unlocked, true)) {
                return true;
            }

            $node = $node->parent;
        }

        return false;
    }

    public function scopeFree(Builder $query): Builder
    {
        return $query->where('is_free', true);
    }

    public function scopeOnSale(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('position');
    }
}
