<?php

namespace App\Modules\Packages\Actions;

use App\Modules\Ads\Support\MediaLimits;
use App\Modules\Core\Services\SettingService;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\PackageSlot;

/**
 * Slots follow the package's ad count. Slots that stay keep their own media
 * limits; a new one starts from the platform defaults.
 */
class SyncSlots
{
    public function __construct(
        private readonly SettingService $settings,
    ) {}

    public function execute(Package $package, int $count): void
    {
        $existing = $package->slots()->get()->keyBy('position');

        foreach (range(1, $count) as $position) {
            if ($existing->has($position)) {
                continue;
            }

            $limits = MediaLimits::fromSettings($this->settings);

            PackageSlot::create([
                'package_id' => $package->getKey(),
                'position' => $position,
                'max_images' => $limits->maxImages,
                'max_image_kb' => $limits->maxImageKb,
                'max_video_files' => $limits->maxVideoFiles,
                'max_video_kb' => $limits->maxVideoKb,
            ]);
        }

        $package->slots()->where('position', '>', $count)->delete();
    }
}
