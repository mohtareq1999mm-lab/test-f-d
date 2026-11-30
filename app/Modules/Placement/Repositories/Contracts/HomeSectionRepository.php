<?php

namespace App\Modules\Placement\Repositories\Contracts;

use App\Modules\Placement\Models\HomeSection;
use Illuminate\Database\Eloquent\Collection;

/**
 * The home page sections: the order they show in, the next free position, and
 * the reorder the Admin drags.
 */
interface HomeSectionRepository
{
    /**
     * @return Collection<int, HomeSection>
     */
    public function ordered(): Collection;

    /**
     * The sections a visitor sees now, in the Admin's order.
     *
     * @return Collection<int, HomeSection>
     */
    public function visibleNow(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): HomeSection;

    /**
     * One past the last position, so a new section lands at the end.
     */
    public function nextPosition(): int;

    /**
     * Every section's position, keyed by id, for the audit entry before a
     * reorder.
     *
     * @return array<int, int>
     */
    public function positions(): array;

    /**
     * @param  array<int, int>  $ids
     */
    public function moveTo(array $ids): void;
}
