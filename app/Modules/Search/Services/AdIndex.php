<?php

namespace App\Modules\Search\Services;

use App\Modules\Ads\Models\Ad;

/**
 * The whole index from the database. Per-ad updates are Scout's: the Searchable
 * trait watches the ad row, so a change of status, price, pin or queue position
 * puts the ad in the index or takes it out by itself, and an approval re-indexes
 * it with the version that just went live.
 *
 * This class exists for the one operation Scout does not do: throwing the copy
 * away and building it again.
 */
class AdIndex
{
    /**
     * The old copy is dropped first, so an ad that stopped being visible cannot
     * survive a rebuild.
     */
    public function rebuild(int $chunk = 200): int
    {
        Ad::removeAllFromSearch();

        $count = 0;

        Ad::query()
            ->visible()
            ->with('approvedContent')
            ->chunkById($chunk, function ($ads) use (&$count): void {
                $count += $ads->count();
                $ads->searchable();
            });

        return $count;
    }
}
