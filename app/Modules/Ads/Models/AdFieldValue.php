<?php

namespace App\Modules\Ads\Models;

use App\Modules\Catalog\Models\CategoryField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One answer on one content version. Values are kept when a field is hidden or
 * the ad moves to another category; they stop being shown, nothing more.
 */
class AdFieldValue extends Model
{
    protected $fillable = ['ad_content_id', 'category_field_id', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(AdContent::class, 'ad_content_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(CategoryField::class, 'category_field_id');
    }
}
