<?php

namespace App\Modules\Ads\Http\Resources;

use App\Modules\Ads\Models\Ad;
use Illuminate\Http\Request;

/**
 * The owner's own view of an ad: the same public body, plus the state it is in,
 * why it was rejected or suspended, and whether an edit is waiting.
 *
 * @mixin Ad
 */
class MyAdResource extends AdResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $body = parent::toArray($request);

        // An ad that was never approved (rejected, or still waiting) has no public
        // version, but its owner still needs to see which ad it is.
        if ($body['title'] === null) {
            $body['title'] = $this->contents()->first()?->title;
        }

        return array_merge($body, [
            'status' => $this->status->value,
            'funding' => $this->funding_source->value,
            'rejection_reason' => $this->rejection_reason,
            'suspension_reason' => $this->suspension_reason,
            'has_pending_edit' => $this->pendingContent()->exists(),
            'draft' => $this->pendingContent === null ? null : [
                'title' => $this->pendingContent->title,
                'submitted_at' => $this->pendingContent->updated_at?->toIso8601String(),
            ],
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ]);
    }
}
