<?php

namespace App\Modules\Placement\Providers;

use App\Modules\Placement\Console\RotateCategoryQueue;
use App\Modules\Placement\Console\SyncCategoryQueue;
use Illuminate\Support\ServiceProvider;

/**
 * The Placement module: where an ad appears without being searched for - the
 * home page sections, the paid home placements, the rotation inside a category
 * and the queue that decides the order.
 */
class PlacementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                RotateCategoryQueue::class,
                SyncCategoryQueue::class,
            ]);
        }
    }
}
