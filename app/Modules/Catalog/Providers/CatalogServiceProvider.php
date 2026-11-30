<?php

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Repositories\Contracts\CategoryRepository;
use App\Modules\Catalog\Repositories\Contracts\FieldTypeRepository;
use App\Modules\Catalog\Repositories\Contracts\LocationRepository;
use App\Modules\Catalog\Repositories\Eloquent\EloquentCategoryRepository;
use App\Modules\Catalog\Repositories\Eloquent\EloquentFieldTypeRepository;
use App\Modules\Catalog\Repositories\Eloquent\EloquentLocationRepository;
use App\Modules\Core\Support\LoadsModuleRoutes;
use Illuminate\Support\ServiceProvider;

/**
 * The Catalog module: the categories a visitor browses, the extra fields each
 * category asks for, the field types those fields use, and the locations an ad
 * is listed in.
 */
class CatalogServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(CategoryRepository::class, EloquentCategoryRepository::class);
        $this->app->bind(LocationRepository::class, EloquentLocationRepository::class);
        $this->app->bind(FieldTypeRepository::class, EloquentFieldTypeRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
