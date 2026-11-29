<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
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
            'is_restricted' => (bool) $this->is_restricted,
            'children' => CategoryResource::collection($this->loadedChildren()),
            'meta' => [
                'title' => $this->name,
                'description' => [
                    'ar' => __('seo.category_description', ['name' => $this->name['ar'] ?? ''], 'ar'),
                    'en' => __('seo.category_description', ['name' => $this->name['en'] ?? $this->name['ar'] ?? ''], 'en'),
                ],
            ],
        ];
    }

    /**
     * The tree is as deep as the Admin built it, so the resource walks whichever
     * level relation the controller loaded: every level for the Admin, only the
     * visible ones for the public side.
     *
     * @return Collection<int, Category>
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
