<?php

namespace App\Modules\Analytics\Repositories\Eloquent;

use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Analytics\Models\AdVisit;
use App\Modules\Analytics\Repositories\Contracts\AdVisitRepository;
use Illuminate\Support\Collection;

class EloquentAdVisitRepository implements AdVisitRepository
{
    public function find(int|string $adId, string $visitorKey): ?AdVisit
    {
        return AdVisit::query()
            ->where('ad_id', $adId)
            ->where('visitor_key', $visitorKey)
            ->first();
    }

    public function create(array $attributes): AdVisit
    {
        return AdVisit::create($attributes);
    }

    public function visitorTotals(array $adIds): Collection
    {
        return AdVisit::query()
            ->whereIn('ad_id', $adIds)
            ->selectRaw('ad_id, count(*) as total')
            ->groupBy('ad_id')
            ->pluck('total', 'ad_id');
    }

    public function contactEventTotals(array $adIds): Collection
    {
        return AdContactEvent::query()
            ->whereIn('ad_id', $adIds)
            ->selectRaw('ad_id, type, count(*) as total, count(distinct user_id) as people')
            ->groupBy('ad_id', 'type')
            ->get()
            ->groupBy('ad_id');
    }
}
