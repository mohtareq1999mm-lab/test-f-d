<?php

namespace App\Modules\Ads\Http\Resources;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The card a visitor compares ads by: one image, the title, where it is, how
 * long ago it went up, its price when it has one, and the two badges the
 * product asked for - featured for a paid ad, new for one posted today.
 *
 * @mixin Ad
 */
class AdCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $content = $this->approvedContent;
        $image = $content?->getMedia(AdContent::COLLECTION_IMAGES)->first();

        return [
            'id' => $this->id,
            'address' => $this->address(),
            'path' => '/ads/'.$this->address(),
            'title' => $content?->title,
            'image' => $image === null ? null : [
                'url' => $image->getUrl(),
                'name' => $image->file_name,
            ],
            'location' => $this->location === null ? null : [
                'id' => $this->location->getKey(),
                'name' => $this->location->name,
            ],
            'price' => $this->price === null ? null : (string) $this->price,
            'published_at' => $this->published_at?->toIso8601String(),
            'posted_since' => $this->published_at?->diffForHumans(),
            'badges' => [
                'featured' => $this->funding_source === AdFunding::Package,
                'new' => $this->published_at !== null && $this->published_at->gt(now()->subDay()),
            ],
        ];
    }
}
