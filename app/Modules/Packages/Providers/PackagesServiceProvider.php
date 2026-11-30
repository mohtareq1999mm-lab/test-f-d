<?php

namespace App\Modules\Packages\Providers;

use App\Modules\Core\Support\LoadsModuleRoutes;
use App\Modules\Packages\Console\ExpireSubscriptions;
use App\Modules\Packages\Console\SendSubscriptionReminders;
use App\Modules\Packages\Repositories\Contracts\PackageRepository;
use App\Modules\Packages\Repositories\Contracts\SubscriptionRepository;
use App\Modules\Packages\Repositories\Eloquent\EloquentPackageRepository;
use App\Modules\Packages\Repositories\Eloquent\EloquentSubscriptionRepository;
use Illuminate\Support\ServiceProvider;

/**
 * The Packages module: the packages an advertiser buys, the slots inside them,
 * the subscription that starts when one is bought, and the reminders that keep
 * the advertiser ahead of its end date.
 */
class PackagesServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(PackageRepository::class, EloquentPackageRepository::class);
        $this->app->bind(SubscriptionRepository::class, EloquentSubscriptionRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        if ($this->app->runningInConsole()) {
            $this->commands([
                ExpireSubscriptions::class,
                SendSubscriptionReminders::class,
            ]);
        }
    }
}
