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

    public function countActiveForSubscription(int $subscriptionId): int
    {
        return HomePlacement::query()
            ->where('subscription_id', $subscriptionId)
            ->where('is_override', false)
            ->where('ends_at', '>', now())
            ->count();
    }

    public function slider(): Collection
    {
        return HomePlacement::query()
            ->running()
            ->with(['ad.approvedContent', 'ad.location', 'subscription'])
            ->orderByRaw('case when position = 0 then 1 else 0 end')
            ->orderBy('position')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();
    }

    public function create(array $attributes): HomePlacement
    {
        return HomePlacement::query()->create($attributes);
    }
}
