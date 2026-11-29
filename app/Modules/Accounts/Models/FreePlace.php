<?php

namespace App\Modules\Accounts\Models;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\MediaLimits;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One free place: the media limits an ad built on that place gets. The Admin
 * edits these on the free allowance screen, one row per free ad.
 */
class FreePlace extends Model
{
    protected $fillable = [
        'position', 'max_images', 'max_image_kb', 'max_video_files', 'max_video_kb',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'max_images' => 'integer',
            'max_image_kb' => 'integer',
            'max_video_files' => 'integer',
            'max_video_kb' => 'integer',
        ];
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function limits(): MediaLimits
    {
        return new MediaLimits(
            maxImages: $this->max_images,
            maxImageKb: $this->max_image_kb,
            maxVideoFiles: $this->max_video_files,
            maxVideoKb: $this->max_video_kb,
        );
    }
}
