<?php

namespace App\Modules\Placement\Http\Resources;

use App\Modules\Placement\Models\HomeSection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A home page section as the Admin edits it: the text in both languages, the
 * period it shows in, and whether it is visible at all.
 *
 * @mixin HomeSection
 */
class HomeSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'position' => $this->position,
            'is_visible' => (bool) $this->is_visible,
            'visible_from' => $this->visible_from?->toIso8601String(),
            'visible_until' => $this->visible_until?->toIso8601String(),
            'title' => $this->title,
            'body' => $this->body,
            'settings' => $this->settings,
            'image' => $this->getFirstMediaUrl(HomeSection::COLLECTION_IMAGE) ?: null,
        ];
    }
}
