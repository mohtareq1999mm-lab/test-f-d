<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Core\Support\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryFieldOption extends Model
{
    use HasTranslations;

    protected $fillable = [
        'category_field_id', 'value', 'name', 'position',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'position' => 'integer',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(CategoryField::class, 'category_field_id');
    }
}
