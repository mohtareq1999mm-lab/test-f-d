<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Actions\CreateLocation;
use App\Modules\Catalog\Actions\DeleteLocation;
use App\Modules\Catalog\Actions\ReorderLocations;
use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Repositories\Contracts\LocationRepository;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

/**
 * The location tree: as deep as the Admin builds it, ordered inside each level,
 * and never moved inside itself.
 */
class LocationService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CreateLocation $createLocation,
        private readonly DeleteLocation $deleteLocation,
        private readonly ReorderLocations $reorderLocations,
        private readonly LocationRepository $locations,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Location
    {
        return $this->createLocation->execute($data, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Location $location, array $data, ?User $actor = null): Location
    {
        $old = [
            'name' => $location->name,
            'parent_id' => $location->parent_id,
            'is_hidden' => $location->is_hidden,
        ];

        $attributes = array_filter([
            'name' => $data['name'] ?? null,
            'slug' => $data['slug'] ?? null,
        ], fn ($value) => $value !== null);

        if (array_key_exists('parent_id', $data)) {
            $parentId = $this->resolveParent($location, $data['parent_id']);

            if ($parentId !== $location->parent_id) {
                $attributes['parent_id'] = $parentId;
                $attributes['position'] = $this->locations->nextPosition($parentId);
            }
        }

        if (array_key_exists('is_hidden', $data)) {
            $attributes['is_hidden'] = (bool) $data['is_hidden'];
        }

        $location->forceFill($attributes)->save();

        $this->audit->record('location.updated', $location, $old, [
            'name' => $location->name,
            'parent_id' => $location->parent_id,
            'is_hidden' => $location->is_hidden,
        ], $actor);

        return $location->refresh();
    }

    public function delete(Location $location, ?User $actor = null): void
    {
        $this->deleteLocation->execute($location, $actor);
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function reorder(?int $parentId, array $ids, ?User $actor = null): void
    {
        $this->reorderLocations->execute($parentId, $ids, $actor);
    }

    private function resolveParent(Location $location, ?int $parentId): ?int
    {
        if ($parentId === null) {
            return null;
        }

        if ($parentId === (int) $location->getKey() || in_array($parentId, $location->descendantIds(), true)) {
            throw ValidationException::withMessages([
                'parent_id' => __('admin.location_cannot_move_inside_itself'),
            ]);
        }

        $this->locations->findOrFail($parentId);

        return $parentId;
    }
}
