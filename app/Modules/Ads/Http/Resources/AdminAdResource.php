<?php

namespace App\Modules\Ads\Http\Resources;

use App\Modules\Ads\Models\Ad;
use Illuminate\Http\Request;

/**
 * The Admin's view: the owner, the funding, the free place it took, and whether
 * an edit is waiting for review.
 *
 * @mixin Ad
 */
class AdminAdResource extends MyAdResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'owner' => [
                'id' => $this->user?->getKey(),
                'name' => $this->user?->name,
                'mobile' => $this->user?->mobile,
            ],
            'free_cycle_started_on' => $this->free_cycle_started_on?->toDateString(),
            'pending_edit' => $this->pendingContent === null ? null : [
                'version' => $this->pendingContent->version,
                'title' => $this->pendingContent->title,
                'submitted_at' => $this->pendingContent->updated_at?->toIso8601String(),
            ],
        ]);
    }
}
