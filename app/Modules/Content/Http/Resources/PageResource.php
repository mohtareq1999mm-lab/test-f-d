<?php

namespace App\Modules\Content\Http\Resources;

use App\Modules\Content\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A page as the visitor reads it: the published text, its version, and its
 * address.
 *
 * @mixin Page
 */
class PageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'version' => $this->current_version,
            'is_published' => (bool) $this->is_published,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
