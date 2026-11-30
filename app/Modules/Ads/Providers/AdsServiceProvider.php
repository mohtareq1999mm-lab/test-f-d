<?php

namespace App\Modules\Ads\Providers;

use App\Modules\Ads\Console\ExpireAds;
use App\Modules\Ads\Console\PurgeDeletedAds;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Ads\Repositories\Eloquent\EloquentAdRepository;
use App\Modules\Core\Support\LoadsModuleRoutes;
use Illuminate\Support\ServiceProvider;

/**
 * The Ads module: an ad, the versions of its words, its answers to the
 * category fields, its contact events, and the moderation that decides whether
 * it goes live.
 */
class AdsServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        // The ad queries live behind one contract, so a caller states what it
        // wants (what a visitor may see, what an owner may list) instead of
        // rebuilding the conditions.
        $this->app->bind(AdRepository::class, EloquentAdRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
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
