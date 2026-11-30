<?php

namespace App\Modules\Placement\Services;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Package;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The ads shown under a similar ad. Only a paid ad whose package allows related
 * ads, under a subscription that still runs, may appear; the list is built once
 * per category and rotates for each ten-minute window, so two visitors in the
 * same window see the same six ads and the next window shows others.
 */
class RelatedAds
{
    public const SHOWN = 6;

    public const WINDOW_MINUTES = 10;

    /**
     * @return Collection<int, Ad>
     */
    public function for(Ad $ad): Collection
    {
        if ($ad->category_id === null) {
            return collect();
        }

        // One list per category per window: built once, and a new one when the
        // window turns, which is what makes the ads rotate.
        $window = intdiv(now()->getTimestamp(), self::WINDOW_MINUTES * 60);

        $ids = Cache::remember(
            'related:category:'.$ad->category_id.':'.$window,
            now()->addMinutes(self::WINDOW_MINUTES),
            fn () => $this->candidateIds((int) $ad->category_id),
        );

        $ids = array_values(array_filter($ids, fn (int $id) => $id !== (int) $ad->getKey()));

        if ($ids === []) {
            return collect();
        }

        $slice = $this->window($ids, $window);

        $ads = Ad::query()
            ->visible()
            ->with(['category', 'location', 'approvedContent'])
            ->whereIn('id', $slice)
            ->get()
            ->keyBy('id');

        return collect($slice)
            ->map(fn (int $id) => $ads->get($id))
            // The cached list can outlive a subscription by a few minutes; the
            // ad's own rights decide, so an ended package never shows.
            ->filter(fn (?Ad $related) => $related !== null && ($related->rights()['related_ads'] ?? false))
            ->values();
    }

    /**
     * @return array<int, int>
     */
    private function candidateIds(int $categoryId): array
    {
        return Ad::query()
            ->visible()
            ->where('category_id', $categoryId)
            ->where('funding_source', AdFunding::Package)
            ->whereHas('subscription', fn (Builder $query) => $query->where('status', SubscriptionStatus::Active))
            ->whereHas('subscription.package', fn (Builder $query) => $query->where('related_ads', true))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Six ads starting where this window left off, wrapping around the list.
     *
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    private function window(array $ids, int $window): array
    {
        $total = count($ids);
        $offset = ($window * self::SHOWN) % $total;

        $slice = [];

        for ($index = 0; $index < min(self::SHOWN, $total); $index++) {
            $slice[] = $ids[($offset + $index) % $total];
        }

        return $slice;
    }
}
