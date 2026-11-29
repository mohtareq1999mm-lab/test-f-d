<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Support\HasTree;
use App\Modules\Core\Support\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

/**
 * A category of the tree: as deep as the Admin builds it, ordered inside each
 * level, and hidden rather than deleted once ads point at it.
 */
class Category extends Model implements Sortable
{
    use HasTranslations;
    use HasTree;
    use SortableTrait;

    /** @var array<string, mixed> */
    public array $sortable = [
        'order_column_name' => 'position',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'parent_id', 'name', 'slug', 'position', 'is_hidden', 'hidden_at', 'is_restricted',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_hidden' => 'boolean',
            'is_restricted' => 'boolean',
            'hidden_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CategoryField::class)->orderBy('position');
    }

    public function buildSortQuery()
    {
        return static::query()->where('parent_id', $this->parent_id);
    }

    /**
     * A restricted category closes its whole branch: the Admin marks the top
     * of it and every child follows.
     */
    public function isRestrictedBranch(): bool
    {
        $node = $this;

        while ($node !== null) {
            if ($node->is_restricted) {
                return true;
            }

            $node = $node->parent;
        }

        return false;
    }
}
