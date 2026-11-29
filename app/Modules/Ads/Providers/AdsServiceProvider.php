<?php

namespace App\Modules\Ads\Providers;

use App\Modules\Ads\Console\ExpireAds;
use App\Modules\Ads\Console\PurgeDeletedAds;
use Illuminate\Support\ServiceProvider;

/**
 * The Ads module: an ad, the versions of its words, its answers to the
 * category fields, its contact events, and the moderation that decides whether
 * it goes live.
 */
class AdsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // The scheduled work that keeps ads honest lives with the module that
        // owns the ads, so it is registered here rather than auto-discovered
        // from app/Console/Commands.
        if ($this->app->runningInConsole()) {
            $this->commands([
                ExpireAds::class,
                PurgeDeletedAds::class,
            ]);
        }
    }
}
