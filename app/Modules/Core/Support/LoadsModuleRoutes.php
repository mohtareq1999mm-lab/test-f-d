<?php

namespace App\Modules\Core\Support;

use Illuminate\Support\Facades\Route;

/**
 * Lets a module provider register its own API routes under the api/v1 prefix
 * and the api middleware group, exactly as the application did when every
 * route lived in one file.
 */
trait LoadsModuleRoutes
{
    protected function loadModuleRoutes(string $path): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1')->middleware('api')->group($path);
    }
}
