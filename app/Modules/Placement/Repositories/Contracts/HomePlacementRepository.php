<?php

namespace App\Modules\Placement\Repositories\Contracts;

use App\Modules\Placement\Models\HomePlacement;
use Illuminate\Database\Eloquent\Collection;

/**
 * The home page placements: what the Admin sees in their order, how much of a
 * subscription's allowance is spent, what the slider shows right now, and the
 * row a new placement is written to.
 */
interface HomePlacementRepository
{
    /**
     * @return Collection<int, HomePlacement>
     */
    public function orderedWithAd(): Collection;

    /**
     * The placements of this subscription that still count against its limit:
     * the ones the Admin placed from the package, not the overrides.
     */
    public function countActiveForSubscription(int $subscriptionId): int;

    /**
     * What the slider shows now, in the order the Admin set: a placement he
     * dragged has a position and comes first in that order, the rest stay
     * newest first.
     *
     * @return Collection<int, HomePlacement>
     */
    public function slider(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): HomePlacement;
}
