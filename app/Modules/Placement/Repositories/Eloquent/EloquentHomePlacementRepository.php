<?php

namespace App\Modules\Placement\Repositories\Eloquent;

use App\Modules\Placement\Models\HomePlacement;
use App\Modules\Placement\Repositories\Contracts\HomePlacementRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentHomePlacementRepository implements HomePlacementRepository
{
    public function orderedWithAd(): Collection
    {
        return HomePlacement::query()
            ->with(['ad.approvedContent', 'subscription'])
            ->orderBy('position')
            ->orderByDesc('starts_at')
            ->get();
    }
}
