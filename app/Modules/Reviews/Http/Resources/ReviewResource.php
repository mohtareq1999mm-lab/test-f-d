<?php

namespace App\Modules\Reviews\Http\Resources;

use App\Modules\Reviews\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ad_id' => $this->ad_id,
            'rating' => (int) $this->ad_rating,
            'advertiser_rating' => $this->advertiser_rating === null ? null : (int) $this->advertiser_rating,
            'comment' => $this->comment,
            'status' => $this->status->value,
            'author' => $this->whenLoaded('user', fn () => $this->user?->name),
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
