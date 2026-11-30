<?php

namespace App\Modules\Analytics\Providers;

use App\Modules\Analytics\Repositories\Contracts\AdVisitRepository;
use App\Modules\Analytics\Repositories\Contracts\DashboardRepository;
use App\Modules\Analytics\Repositories\Eloquent\EloquentAdVisitRepository;
use App\Modules\Analytics\Repositories\Eloquent\EloquentDashboardRepository;
use App\Modules\Core\Support\LoadsModuleRoutes;
use Illuminate\Support\ServiceProvider;

/**
 * The Analytics module: the visits an ad receives and the numbers an advertiser
 * or an admin reads back from them.
 */
class AnalyticsServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(AdVisitRepository::class, EloquentAdVisitRepository::class);
        $this->app->bind(DashboardRepository::class, EloquentDashboardRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
