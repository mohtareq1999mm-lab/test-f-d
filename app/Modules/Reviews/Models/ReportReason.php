<?php

namespace App\Modules\Reviews\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The reasons a visitor may pick when reporting an ad. The list belongs to the
 * admins, not to the code.
 */
class ReportReason extends Model
{
    protected $fillable = ['name', 'is_active', 'position'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function label(): string
    {
        $name = $this->name ?? [];

        return $name[app()->getLocale()] ?? $name['ar'] ?? $name['en'] ?? '';
    }
}
