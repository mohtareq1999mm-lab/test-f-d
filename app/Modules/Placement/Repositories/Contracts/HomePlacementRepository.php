<?php

namespace App\Modules\Placement\Repositories\Contracts;

use App\Modules\Placement\Models\HomePlacement;
use Illuminate\Database\Eloquent\Collection;

/**
 * The home page placements the Admin sees: in their order, with the ad and the
 * subscription each one came from.
 */
interface HomePlacementRepository
{
    /**
     * @return Collection<int, HomePlacement>
     */
    public function orderedWithAd(): Collection;
}
