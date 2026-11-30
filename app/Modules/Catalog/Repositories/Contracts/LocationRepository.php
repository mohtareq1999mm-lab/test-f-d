<?php

namespace App\Modules\Catalog\Repositories\Contracts;

use App\Modules\Catalog\Models\Location;
use Illuminate\Database\Eloquent\Collection;

interface LocationRepository
{
    /**
     * The whole tree for the admin, hidden nodes included.
     *
     * @return Collection<int, Location>
     */
    public function adminTree(): Collection;

    /**
     * The tree a visitor sees: visible nodes only.
     *
     * @return Collection<int, Location>
     */
    public function visibleTree(): Collection;

    public function findOrFail(int|string $id): Location;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Location;

    /**
     * The position a node takes at the end of the level under this parent.
     */
    public function nextPosition(?int $parentId): int;

    /**
     * The nodes of this level that are among the given ids.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Location>
     */
    public function inLevel(?int $parentId, array $ids): Collection;

    public function setPosition(int|string $id, int $position): void;
}
