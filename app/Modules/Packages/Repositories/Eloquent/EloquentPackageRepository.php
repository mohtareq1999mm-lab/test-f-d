<?php

namespace App\Modules\Packages\Repositories\Eloquent;

use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Repositories\Contracts\PackageRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentPackageRepository implements PackageRepository
{
    public function onSale(): Collection
    {
        return Package::query()
            ->onSale()
            ->with(['slots', 'categories'])
            ->get();
    }

    public function allOrdered(): Collection
    {
        return Package::query()
            ->with(['slots', 'categories'])
            ->orderBy('position')
            ->get();
    }

    public function findOrFail(int|string $id): Package
    {
        return Package::query()->findOrFail($id);
    }

    public function nextPosition(): int
    {
        return (int) Package::query()->max('position') + 1;
    }

    public function slugExists(string $slug): bool
    {
        return Package::query()->where('slug', $slug)->exists();
    }

    public function create(array $attributes): Package
    {
        return Package::create($attributes);
    }
}
