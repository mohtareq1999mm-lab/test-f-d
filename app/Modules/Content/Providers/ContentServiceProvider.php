<?php

namespace App\Modules\Content\Providers;

use App\Modules\Content\Repositories\Contracts\PageRepository;
use App\Modules\Content\Repositories\Eloquent\EloquentPageRepository;
use App\Modules\Core\Support\LoadsModuleRoutes;
use Illuminate\Support\ServiceProvider;

/**
 * The Content module: the static pages the site publishes (about, terms,
 * privacy), their version history, and the admin screens that edit them.
 */
class ContentServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(PageRepository::class, EloquentPageRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
    }
}
