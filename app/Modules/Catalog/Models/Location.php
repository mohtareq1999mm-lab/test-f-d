<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Support\HasTree;
use App\Modules\Core\Support\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

/**
 * The location tree: a governorate, its areas, and as many levels below them as
 * the Admin builds. An account points at one node; an ad will point at one too.
 */
class Location extends Model implements Sortable
{
    use HasTranslations;
    use HasTree;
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

    public function buildSortQuery()
    {
        return static::query()->where('parent_id', $this->parent_id);
    }
}
