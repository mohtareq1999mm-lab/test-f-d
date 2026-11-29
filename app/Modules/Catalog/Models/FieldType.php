<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Core\Support\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The library of input types. A type knows how a value is validated and whether
 * it carries options or files; it knows nothing about categories or labels.
 */
class FieldType extends Model
{
    use HasTranslations;

    protected $fillable = [
        'key', 'name', 'validation_rule', 'is_media', 'has_options',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_media' => 'boolean',
            'has_options' => 'boolean',
        ];
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CategoryField::class);
    }
}
