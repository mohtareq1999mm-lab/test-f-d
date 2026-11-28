<?php

namespace App\Http\Resources;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a buyer sees of a package, and what the Admin edits: the counter, the
 * rights, the slots' media limits and the restricted categories it unlocks.
 *
 * @mixin Package
 */
class PackageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => (string) $this->price,
            'is_free' => (bool) $this->is_free,
            'is_active' => (bool) $this->is_active,
            'auto_grant' => (bool) $this->auto_grant,
            'ads_count' => $this->ads_count,
            'period_days' => $this->period_days,
            'rights' => [
                'home_ads_count' => $this->home_ads_count,
                'top_of_category' => (bool) $this->top_of_category,
                'related_ads' => (bool) $this->related_ads,
            ],
            'slots' => $this->whenLoaded('slots', fn () => $this->slots->map(fn ($slot) => [
                'id' => $slot->getKey(),
                'position' => $slot->position,
                'max_images' => $slot->max_images,
                'max_image_kb' => $slot->max_image_kb,
                'max_video_files' => $slot->max_video_files,
                'max_video_kb' => $slot->max_video_kb,
            ])->values()->all()),
            'category_ids' => $this->whenLoaded('categories', fn () => $this->categories->pluck('id')->all()),
        ];
    }
}
