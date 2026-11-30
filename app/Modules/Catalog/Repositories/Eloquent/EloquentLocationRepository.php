<?php

namespace App\Modules\Catalog\Repositories\Eloquent;

use App\Modules\Catalog\Models\Location;
use App\Modules\Catalog\Repositories\Contracts\LocationRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentLocationRepository implements LocationRepository
{
    public function adminTree(): Collection
    {
        return Location::query()
            ->whereNull('parent_id')
            ->with('childrenRecursive')
            ->orderBy('position')
            ->get();
    }

    public function visibleTree(): Collection
    {
        return Location::query()
            ->visible()
            ->whereNull('parent_id')
            ->with('visibleChildren')
            ->orderBy('position')
            ->get();
    }

    public function findOrFail(int|string $id): Location
    {
        return Location::query()->findOrFail($id);
    }

    public function create(array $attributes): Location
    {
        return Location::create($attributes);
    }

    public function nextPosition(?int $parentId): int
    {
        return (int) Location::query()
            ->where('parent_id', $parentId)
            ->max('position') + 1;
    }

    public function inLevel(?int $parentId, array $ids): Collection
    {
        return Location::query()
            ->where('parent_id', $parentId)
            ->whereIn('id', $ids)
            ->get();
    }

    public function setPosition(int|string $id, int $position): void
    {
        Location::query()->whereKey($id)->update(['position' => $position]);
    }
}
