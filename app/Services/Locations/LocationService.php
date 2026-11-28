<?php

namespace App\Services\Locations;

use App\Models\Location;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The location tree: a governorate and its areas, two levels, ordered per level.
 * An account points at an area; an ad will point at one in Epic 3.
 */
class LocationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, ?User $actor = null): Location
    {
        if (($data['parent_id'] ?? null) !== null) {
            $parent = Location::query()->findOrFail($data['parent_id']);

            if (! $parent->isMain()) {
                throw ValidationException::withMessages([
                    'parent_id' => __('admin.locations_two_levels'),
                ]);
            }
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

    public function update(Location $location, array $data, ?User $actor = null): Location
    {
        $old = ['name' => $location->name, 'is_hidden' => $location->is_hidden];

        $attributes = array_filter([
            'name' => $data['name'] ?? null,
            'slug' => $data['slug'] ?? null,
        ], fn ($value) => $value !== null);

        if (array_key_exists('is_hidden', $data)) {
            $attributes['is_hidden'] = (bool) $data['is_hidden'];
        }

        $location->forceFill($attributes)->save();

        $this->audit->record('location.updated', $location, $old, [
            'name' => $location->name,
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

    public function reorder(?int $parentId, array $ids, ?User $actor = null): void
    {
        $found = Location::query()->where('parent_id', $parentId)->whereIn('id', $ids)->count();

        if ($found !== count($ids)) {
            throw ValidationException::withMessages([
                'ids' => __('admin.reorder_same_level'),
            ]);
        }

        DB::transaction(function () use ($ids, $parentId, $actor) {
            foreach (array_values($ids) as $index => $id) {
                Location::query()->whereKey($id)->update(['position' => $index + 1]);
            }

            $this->audit->record('location.reordered', Location::class, [], [
                'parent_id' => $parentId,
                'ids' => $ids,
            ], $actor);
        });
    }
}
