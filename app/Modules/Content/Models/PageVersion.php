<?php

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The text of one version of a page, kept as it was published.
 */
class PageVersion extends Model
{
    protected $fillable = ['page_id', 'version', 'title', 'body', 'created_by'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'body' => 'array',
            'version' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
