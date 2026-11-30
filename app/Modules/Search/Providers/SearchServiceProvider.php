<?php

namespace App\Modules\Search\Providers;

use App\Modules\Core\Support\LoadsModuleRoutes;
use App\Modules\Search\Console\RebuildSearchIndex;
use App\Modules\Search\Repositories\Contracts\SearchRepository;
use App\Modules\Search\Repositories\Eloquent\EloquentSearchRepository;
use Illuminate\Support\ServiceProvider;

/**
 * The Search module: the index an ad is written into, the query a visitor's
 * search turns into, the sitemap search engines read, and the command that
 * rebuilds the index from the database.
 */
class SearchServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(SearchRepository::class, EloquentSearchRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        if ($this->app->runningInConsole()) {
            $this->commands([
                RebuildSearchIndex::class,
            ]);
        }
    }
}
