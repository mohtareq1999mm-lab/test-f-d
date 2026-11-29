<?php

namespace App\Modules\Packages\Models;

use App\Modules\Ads\Support\MediaLimits;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One ad's place inside a package, with the media limits that ad is built
 * under. The free package has one slot per free ad.
 */
class PackageSlot extends Model
{
    protected $fillable = [
        'package_id', 'position', 'max_images', 'max_image_kb',
        'max_video_files', 'max_video_kb',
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

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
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
