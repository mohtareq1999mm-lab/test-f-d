<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin Location
 */
class LocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'position' => $this->position,
            'is_hidden' => $this->is_hidden,
            'children' => LocationResource::collection($this->loadedChildren()),
        ];
    }

    /**
     * @return Collection<int, Location>
     */
    private function loadedChildren(): Collection
    {
        foreach (['childrenRecursive', 'visibleChildren', 'children'] as $relation) {
            if ($this->relationLoaded($relation)) {
                return $this->{$relation};
            }
        }

        return collect();
    }
}
