<?php

namespace App\Modules\Placement\Models;

use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One ad's place in its category's top queue. The entry at the lowest position
 * holds the first place until its turn ends, then it moves to the end and the
 * next one takes over.
 */
class AdQueueEntry extends Model
{
    protected $fillable = [
        'category_id', 'ad_id', 'position', 'hold_hours', 'holds_until', 'arranged',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'hold_hours' => 'integer',
            'holds_until' => 'datetime',
            'arranged' => 'boolean',
        ];
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }
}
