<?php

namespace App\Modules\Placement\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * One block of the home page the Admin builds: a banner, the categories, the
 * paid slider or a text block, in the order he set and for the period he set.
 */
class HomeSection extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const TYPES = ['banner', 'categories', 'ads_slider', 'text_block'];

    public const COLLECTION_IMAGE = 'image';

    protected $fillable = [
        'type', 'position', 'is_visible', 'visible_from', 'visible_until',
        'title', 'body', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_visible' => 'boolean',
            'visible_from' => 'datetime',
            'visible_until' => 'datetime',
            'title' => 'array',
            'body' => 'array',
            'settings' => 'array',
        ];
    }

    /**
     * The sections a visitor sees right now: visible, and inside the period the
     * Admin set (a null end means it stays).
     */
    public function scopeVisibleNow(Builder $query): Builder
    {
        return $query->where('is_visible', true)
            ->where(fn (Builder $inner) => $inner->whereNull('visible_from')->orWhere('visible_from', '<=', now()))
            ->where(fn (Builder $inner) => $inner->whereNull('visible_until')->orWhere('visible_until', '>=', now()));
    }
}
