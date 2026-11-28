<?php

namespace App\Models;

use App\Support\Translation\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

/**
 * The location tree: a governorate and its areas. Two levels, ordered per
 * parent; an account points at an area and an ad will point at one too.
 */
class Location extends Model implements Sortable
{
    use HasTranslations;
    use SortableTrait;

    /** @var array<string, mixed> */
    public array $sortable = [
        'order_column_name' => 'position',
        'sort_when_creating' => true,
    ];

    protected $fillable = ['parent_id', 'name', 'slug', 'position', 'is_hidden'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_hidden' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function isMain(): bool
    {
        return $this->parent_id === null;
    }

    public function buildSortQuery()
    {
        return static::query()->where('parent_id', $this->parent_id);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
    }
}
