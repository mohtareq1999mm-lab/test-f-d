<?php

namespace App\Modules\Reviews\Actions;

use App\Modules\Ads\Models\Ad;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use Illuminate\Support\Facades\DB;

/**
 * Rebuild the ad's counters from the approved reviews, and the advertiser's
 * average from all approved reviews on all their ads.
 */
class RefreshCounts
{
    public function execute(?Ad $ad): void
    {
        if ($ad === null) {
            return;
        }

        $stats = DB::table('reviews')
            ->where('ad_id', $ad->getKey())
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('count(*) as total, avg(ad_rating) as average, sum(case when ad_rating >= 4 then 1 else 0 end) as good')
            ->first();

        $advertiserAverage = DB::table('reviews')
            ->join('ads', 'ads.id', '=', 'reviews.ad_id')
            ->where('ads.user_id', $ad->user_id)
            ->where('reviews.status', ReviewStatus::Approved->value)
            ->whereNotNull('reviews.advertiser_rating')
            ->avg('reviews.advertiser_rating');

        $ad->forceFill([
            'reviews_count' => (int) ($stats->total ?? 0),
            'good_reviews_count' => (int) ($stats->good ?? 0),
            'rating_avg' => round((float) ($stats->average ?? 0), 2),
            'advertiser_rating_avg' => round((float) ($advertiserAverage ?? 0), 2),
        ])->save();

        $ad->searchable();
    }
}
