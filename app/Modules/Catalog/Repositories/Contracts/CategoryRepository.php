<?php

namespace App\Modules\Catalog\Repositories\Contracts;

use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Collection;

interface CategoryRepository
{
    /**
     * The whole tree for the admin, hidden nodes included.
     *
     * @return Collection<int, Category>
     */
    public function adminTree(): Collection;

    /**
     * The tree a visitor sees: visible nodes only.
     *
     * @return Collection<int, Category>
     */
    public function visibleTree(): Collection;

    /**
     * The categories a home page section shows: the ones it names, or the top
     * level when it names none, with the children a visitor may see.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Category>
     */
    public function forHome(array $ids): Collection;

    public function findOrFail(int|string $id): Category;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Category;

    /**
     * The position a node takes at the end of the level under this parent.
     */
    public function nextPosition(?int $parentId): int;

    /**
     * The nodes of this level that are among the given ids.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Category>
     */
    public function inLevel(?int $parentId, array $ids): Collection;

    public function setPosition(int|string $id, int $position): void;
}
