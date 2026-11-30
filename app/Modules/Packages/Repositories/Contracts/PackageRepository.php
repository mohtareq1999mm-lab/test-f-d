<?php

namespace App\Modules\Packages\Repositories\Contracts;

use App\Modules\Packages\Models\Package;
use Illuminate\Database\Eloquent\Collection;

/**
 * The package reads: what is on sale, what the Admin sees, and the two facts
 * creating a package needs (the next position and whether a slug is taken).
 */
interface PackageRepository
{
    /**
     * @return Collection<int, Package>
     */
    public function onSale(): Collection;

    /**
     * @return Collection<int, Package>
     */
    public function allOrdered(): Collection;

    public function findOrFail(int|string $id): Package;

    public function nextPosition(): int;

    public function slugExists(string $slug): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Package;
}
