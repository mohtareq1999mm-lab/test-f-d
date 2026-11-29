<?php

namespace App\Modules\Packages\Http\Resources;

use App\Modules\Packages\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the advertiser sees of a subscription: the package, where it stands,
 * when it ends and how many ads are left (calculated, never stored).
 *
 * @mixin Subscription
 */
class SubscriptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'package' => [
                'id' => $this->package?->getKey(),
                'name' => $this->package?->name,
                'ads_count' => $this->package?->ads_count,
            ],
            'status' => $this->status->value,
            'source' => $this->source->value,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_on' => $this->endsOn(),
            'remaining_ads' => $this->remainingAds(),
            'used_ads' => $this->usedAds(),
        ];
    }
}
