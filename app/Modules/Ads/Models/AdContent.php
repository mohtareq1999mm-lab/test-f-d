<?php

namespace App\Modules\Ads\Models;

use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * One version of an ad's content. The approved version is what visitors read;
 * an edit is a new pending version, so nothing a visitor sees changes until the
 * Admin approves it.
 */
class AdContent extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const COLLECTION_IMAGES = 'images';

    public const COLLECTION_VIDEO = 'video';

    protected $fillable = [
        'ad_id', 'version', 'status', 'title', 'description', 'slug', 'video_link',
        'rejection_reason', 'reviewed_by', 'reviewed_at', 'search_text', 'title_text',
    ];

    protected function casts(): array
    {
        return [
            'status' => AdContentStatus::class,
            'title' => 'array',
            'description' => 'array',
            'reviewed_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(AdFieldValue::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION_IMAGES);

        // A video is one file at most: the limits come from the ad's slot, and a
        // second file would be refused by validation before it reaches here.
        $this->addMediaCollection(self::COLLECTION_VIDEO)->singleFile();
    }
}
