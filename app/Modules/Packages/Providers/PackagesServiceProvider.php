<?php

namespace App\Modules\Packages\Providers;

use App\Modules\Packages\Console\ExpireSubscriptions;
use App\Modules\Packages\Console\SendSubscriptionReminders;
use Illuminate\Support\ServiceProvider;

/**
 * The Packages module: the packages an advertiser buys, the slots inside them,
 * the subscription that starts when one is bought, and the reminders that keep
 * the advertiser ahead of its end date.
 */
class PackagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ExpireSubscriptions::class,
                SendSubscriptionReminders::class,
            ]);
        }
    }
}
