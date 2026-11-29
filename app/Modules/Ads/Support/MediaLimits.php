<?php

namespace App\Modules\Ads\Support;

use App\Modules\Core\Services\SettingService;

/**
 * How much media one ad may carry. The numbers belong to the ad's slot inside
 * the package (Product Owner decision, Nov 29), so they are handed to the rules
 * by whoever knows the ad; this object just carries them and knows how to start
 * a slot from the platform defaults.
 */
final class MediaLimits
{
    public function __construct(
        public readonly int $maxImages,
        public readonly int $maxImageKb,
        public readonly int $maxVideoFiles,
        public readonly int $maxVideoKb,
    ) {}

    /**
     * The numbers a new package slot starts from before the Admin edits them.
     */
    public static function fromSettings(SettingService $settings): self
    {
        return new self(
            maxImages: (int) $settings->get('content.media_max_images', 10),
            maxImageKb: (int) $settings->get('content.media_max_image_kb', 5120),
            maxVideoFiles: 1,
            maxVideoKb: (int) $settings->get('content.media_max_video_mb', 50) * 1024,
        );
    }

    public function maxFilesFor(string $typeKey): int
    {
        return $typeKey === 'video' ? $this->maxVideoFiles : $this->maxImages;
    }

    public function maxSizeKbFor(string $typeKey): int
    {
        return $typeKey === 'video' ? $this->maxVideoKb : $this->maxImageKb;
    }
}
