<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The location tree: as deep as the Admin builds it, ordered inside each level,
 * and never moved inside itself.
 */
class LocationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $actor = null): Location
    {
        if (($data['parent_id'] ?? null) !== null) {
            Location::query()->findOrFail($data['parent_id']);
        }

        return DB::transaction(function () use ($data, $actor) {
            $location = Location::create([
                'parent_id' => $data['parent_id'] ?? null,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'is_hidden' => (bool) ($data['is_hidden'] ?? false),
            ]);

            $this->audit->record('location.created', $location, [], [
                'name' => $location->name,
                'parent_id' => $location->parent_id,
            ], $actor);

            return $location->refresh();
        });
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
                $attributes['position'] = (int) Location::query()
                    ->where('parent_id', $parentId)
                    ->max('position') + 1;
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
        if ($location->children()->exists()) {
            throw ValidationException::withMessages([
                'location' => __('admin.location_has_children'),
            ]);
        }

        $old = ['name' => $location->name, 'parent_id' => $location->parent_id];

        DB::transaction(function () use ($location, $old, $actor) {
            $location->delete();

            $this->audit->record('location.deleted', Location::class, $old, [], $actor);
        });
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function reorder(?int $parentId, array $ids, ?User $actor = null): void
    {
        $locations = Location::query()
            ->where('parent_id', $parentId)
            ->whereIn('id', $ids)
            ->get();

        if ($locations->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => __('admin.reorder_same_level'),
            ]);
        }

        DB::transaction(function () use ($ids, $actor, $parentId) {
            foreach (array_values($ids) as $index => $id) {
                Location::query()->whereKey($id)->update(['position' => $index + 1]);
            }

            $this->audit->record('location.reordered', Location::class, [], [
                'parent_id' => $parentId,
                'ids' => $ids,
            ], $actor);
        });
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

        Location::query()->findOrFail($parentId);

        return $parentId;
    }
}
