<?php

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A page the Admin writes and publishes himself. Terms and Privacy keep a
 * version for every published change, so a registration records which text the
 * person accepted.
 */
class Page extends Model
{
    public const TYPES = ['page', 'terms', 'privacy'];

    public const VERSIONED = ['terms', 'privacy'];

    protected $fillable = ['slug', 'type', 'title', 'body', 'is_published', 'current_version'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'body' => 'array',
            'is_published' => 'boolean',
            'current_version' => 'integer',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class)->orderByDesc('version');
    }

    public function isVersioned(): bool
    {
        return in_array($this->type, self::VERSIONED, true);
    }
}
