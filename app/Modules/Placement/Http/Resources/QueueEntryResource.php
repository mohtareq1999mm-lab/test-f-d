<?php

namespace App\Modules\Placement\Http\Resources;

use App\Modules\Placement\Models\AdQueueEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One place in a category's queue, as the Admin screen reads it.
 *
 * @mixin AdQueueEntry
 */
class QueueEntryResource extends JsonResource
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
                'is_pinned' => (bool) $this->ad?->is_pinned,
                'published_at' => $this->ad?->published_at?->toIso8601String(),
            ],
            'hold_hours' => $this->hold_hours,
            'holds_until' => $this->holds_until?->toIso8601String(),
            'arranged' => (bool) $this->arranged,
        ];
    }
}
