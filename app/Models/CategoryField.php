<?php

namespace App\Models;

use App\Support\Translation\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

/**
 * One question on the ad form of one category: which type it uses, the label in
 * each language, whether it is required or filterable, and where it sits. A
 * removed field is hidden, never deleted, so the values saved on ads stay.
 */
class CategoryField extends Model implements Sortable
{
    use HasTranslations;
    use SortableTrait;

    /** @var array<string, mixed> */
    public array $sortable = [
        'order_column_name' => 'position',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'category_id', 'field_type_id', 'key', 'label', 'placeholder',
        'is_required', 'is_filterable', 'position', 'is_hidden', 'hidden_at',
        'max_files', 'max_size_kb', 'allows_link',
    ];

    protected function casts(): array
    {
        return [
            'label' => 'array',
            'placeholder' => 'array',
            'is_required' => 'boolean',
            'is_filterable' => 'boolean',
            'is_hidden' => 'boolean',
            'hidden_at' => 'datetime',
            'position' => 'integer',
            'max_files' => 'integer',
            'max_size_kb' => 'integer',
            'allows_link' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function fieldType(): BelongsTo
    {
        return $this->belongsTo(FieldType::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(CategoryFieldOption::class)->orderBy('position');
    }

    public function buildSortQuery()
    {
        return static::query()->where('category_id', $this->category_id);
    }
}
