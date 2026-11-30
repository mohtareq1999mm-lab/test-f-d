<?php

namespace App\Modules\Accounts\Repositories\Contracts;

use App\Modules\Accounts\Models\FreePlace;
use Illuminate\Database\Eloquent\Collection;

interface FreePlaceRepository
{
    /**
     * @return Collection<int, FreePlace>
     */
    public function ordered(): Collection;

    public function find(mixed $id): ?FreePlace;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): FreePlace;

    /**
     * Remove every place after the given position.
     */
    public function deleteAfter(int $position): void;
}
