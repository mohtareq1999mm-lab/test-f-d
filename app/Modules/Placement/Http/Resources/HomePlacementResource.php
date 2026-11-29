<?php

namespace App\Modules\Placement\Http\Resources;

use App\Modules\Placement\Models\HomePlacement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An ad's time on the home page, as the Admin screen reads it.
 *
 * @mixin HomePlacement
 */
class HomePlacementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'ad' => [
                'id' => $this->ad?->getKey(),
                'title' => $this->ad?->approvedContent?->title,
                'address' => $this->ad?->address(),
            ],
            'subscription_id' => $this->subscription_id,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'is_override' => (bool) $this->is_override,
            'showing' => $this->isShowing(),
        ];
    }
}
