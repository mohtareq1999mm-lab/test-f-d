<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Console\CheckConfiguration;
use App\Modules\Core\Repositories\Contracts\AuditLogRepository;
use App\Modules\Core\Repositories\Contracts\SettingRepository;
use App\Modules\Core\Repositories\Eloquent\EloquentAuditLogRepository;
use App\Modules\Core\Repositories\Eloquent\EloquentSettingRepository;
use App\Modules\Core\Support\LoadsModuleRoutes;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\ServiceProvider;

/**
 * The Core module: the account record itself, the verification codes and
 * refresh tokens behind a session, the settings table, the audit log, and the
 * cross-cutting support (time, translation, redaction, resilience).
 */
class CoreServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/core.php', 'core');

        $this->app->bind(AuditLogRepository::class, EloquentAuditLogRepository::class);
        $this->app->bind(SettingRepository::class, EloquentSettingRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        // Laravel only auto-discovers commands under app/Console/Commands, and
        // the deployment check now lives with the settings it checks.
        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckConfiguration::class,
            ]);
        }

        // A model's factory lives in its own module: App\Modules\<Module>\Models\Ad
        // is built by App\Modules\<Module>\Database\Factories\AdFactory.
        Factory::guessFactoryNamesUsing(
            fn (string $modelName): string => preg_replace('/\\\\Models\\\\.*$/', '', $modelName).'\\Database\\Factories\\'.class_basename($modelName).'Factory',
        );
    }
}
