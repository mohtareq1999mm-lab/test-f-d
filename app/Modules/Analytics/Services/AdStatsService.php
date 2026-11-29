<?php

namespace App\Modules\Analytics\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Analytics\Models\AdVisit;
use Illuminate\Support\Collection;

/**
 * The numbers an advertiser sees for one ad. A reveal counts people, the
 * WhatsApp and call numbers count clicks: the platform calls all of them
 * contact requests, never conversations or customers.
 */
class AdStatsService
{
    /**
     * @return array{visitors:int, contact_reveals:int, whatsapp_clicks:int, call_clicks:int}
     */
    public function for(Ad $ad): array
    {
        return $this->forMany(collect([$ad]))[$ad->getKey()];
    }

    /**
     * @param  Collection<int, Ad>  $ads
     * @return array<int, array{visitors:int, contact_reveals:int, whatsapp_clicks:int, call_clicks:int}>
     */
    public function forMany(Collection $ads): array
    {
        $ids = $ads->pluck('id')->all();

        $visitors = AdVisit::query()
            ->whereIn('ad_id', $ids)
            ->selectRaw('ad_id, count(*) as total')
            ->groupBy('ad_id')
            ->pluck('total', 'ad_id');

        $events = AdContactEvent::query()
            ->whereIn('ad_id', $ids)
            ->selectRaw('ad_id, type, count(*) as total, count(distinct user_id) as people')
            ->groupBy('ad_id', 'type')
            ->get()
            ->groupBy('ad_id');

        $out = [];

        foreach ($ids as $id) {
            $byType = ($events[$id] ?? collect())->keyBy('type');

            $out[$id] = [
                'visitors' => (int) ($visitors[$id] ?? 0),
                'contact_reveals' => (int) ($byType[AdContactEvent::TYPE_REVEAL]->people ?? 0),
                'whatsapp_clicks' => (int) ($byType[AdContactEvent::TYPE_WHATSAPP]->total ?? 0),
                'call_clicks' => (int) ($byType[AdContactEvent::TYPE_CALL]->total ?? 0),
            ];
        }

        return $out;
    }
}
