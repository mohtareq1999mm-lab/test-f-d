<?php

namespace App\Modules\Reviews\Providers;

use App\Modules\Core\Support\LoadsModuleRoutes;
use App\Modules\Reviews\Repositories\Contracts\ReportReasonRepository;
use App\Modules\Reviews\Repositories\Contracts\ReportRepository;
use App\Modules\Reviews\Repositories\Contracts\ReviewRepository;
use App\Modules\Reviews\Repositories\Eloquent\EloquentReportReasonRepository;
use App\Modules\Reviews\Repositories\Eloquent\EloquentReportRepository;
use App\Modules\Reviews\Repositories\Eloquent\EloquentReviewRepository;
use Illuminate\Support\ServiceProvider;

/**
 * The Reviews module: a visitor's rating of an ad, and the reports that send an
 * ad, a review or a user to the moderators.
 */
class ReviewsServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(ReviewRepository::class, EloquentReviewRepository::class);
        $this->app->bind(ReportRepository::class, EloquentReportRepository::class);
        $this->app->bind(ReportReasonRepository::class, EloquentReportReasonRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
