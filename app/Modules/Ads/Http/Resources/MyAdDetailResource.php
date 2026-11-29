<?php

namespace App\Modules\Ads\Http\Resources;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use Illuminate\Http\Request;

/**
 * The owner's view of one ad: the full approved body, the status the list
 * shows, and the raw values the edit form is filled with. A draft waiting for
 * approval is what the form edits, so the owner never overwrites work already
 * in review.
 *
 * @mixin Ad
 */
class MyAdDetailResource extends AdResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $content = $this->content();

        return array_merge(parent::toArray($request), [
            'status' => $this->status->value,
            'funding' => $this->funding_source->value,
            'rejection_reason' => $this->rejection_reason,
            'suspension_reason' => $this->suspension_reason,
            'has_pending_edit' => $this->pendingContent()->exists(),
            'contact_whatsapp' => (bool) $this->contact_whatsapp,
            'contact_phone' => (bool) $this->contact_phone,
            'whatsapp_number' => $this->whatsapp_number,
            'phone_number' => $this->phone_number,
            'category_id' => $this->category_id,
            'location_id' => $this->location_id,
            // The edit form posts `fields[<field id>] = value`.
            // An object: the resource filter renumbers integer-keyed arrays into a list.
            'values' => new \ArrayObject($this->values($content)),
        ]);
    }

    protected function content(): ?AdContent
    {
        return $this->pendingContent ?? $this->approvedContent;
    }

    /**
     * @return array<string, mixed>
     */
    private function values(?AdContent $content): array
    {
        if ($content === null) {
            return [];
        }

        $values = [];

        foreach ($content->values()->get() as $value) {
            $values[(string) $value->category_field_id] = $value->value;
        }

        return $values;
    }
}
