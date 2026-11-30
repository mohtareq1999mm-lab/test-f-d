<?php

namespace App\Modules\Accounts\Repositories\Eloquent;

use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Accounts\Repositories\Contracts\FreePlaceRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentFreePlaceRepository implements FreePlaceRepository
{
    public function ordered(): Collection
    {
        return FreePlace::query()->orderBy('position')->get();
    }

    public function find(mixed $id): ?FreePlace
    {
        return FreePlace::query()->find($id);
    }

    public function create(array $attributes): FreePlace
    {
        return FreePlace::create($attributes);
    }

    public function deleteAfter(int $position): void
    {
        FreePlace::query()->where('position', '>', $position)->delete();
    }
}
