<?php

namespace App\Modules\Search\Providers;

use App\Modules\Search\Console\RebuildSearchIndex;
use Illuminate\Support\ServiceProvider;

/**
 * The Search module: the index an ad is written into, the query a visitor's
 * search turns into, the sitemap search engines read, and the command that
 * rebuilds the index from the database.
 */
class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                RebuildSearchIndex::class,
            ]);
        }
    }
}
