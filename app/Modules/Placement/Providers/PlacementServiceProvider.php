<?php

namespace App\Modules\Placement\Providers;

use App\Modules\Core\Support\LoadsModuleRoutes;
use App\Modules\Placement\Console\RotateCategoryQueue;
use App\Modules\Placement\Console\SyncCategoryQueue;
use App\Modules\Placement\Repositories\Contracts\CategoryQueueRepository;
use App\Modules\Placement\Repositories\Contracts\HomePlacementRepository;
use App\Modules\Placement\Repositories\Contracts\HomeSectionRepository;
use App\Modules\Placement\Repositories\Contracts\PlacementAdRepository;
use App\Modules\Placement\Repositories\Eloquent\EloquentCategoryQueueRepository;
use App\Modules\Placement\Repositories\Eloquent\EloquentHomePlacementRepository;
use App\Modules\Placement\Repositories\Eloquent\EloquentHomeSectionRepository;
use App\Modules\Placement\Repositories\Eloquent\EloquentPlacementAdRepository;
use Illuminate\Support\ServiceProvider;

/**
 * The Placement module: where an ad appears without being searched for - the
 * home page sections, the paid home placements, the rotation inside a category
 * and the queue that decides the order.
 */
class PlacementServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(HomeSectionRepository::class, EloquentHomeSectionRepository::class);
        $this->app->bind(CategoryQueueRepository::class, EloquentCategoryQueueRepository::class);
        $this->app->bind(HomePlacementRepository::class, EloquentHomePlacementRepository::class);
        $this->app->bind(PlacementAdRepository::class, EloquentPlacementAdRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        if ($this->app->runningInConsole()) {
            $this->commands([
                RotateCategoryQueue::class,
                SyncCategoryQueue::class,
            ]);
        }
    }
}
