<?php

namespace App\Modules\Core\Providers;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\ServiceProvider;

/**
 * The Core module: the account record itself, the verification codes and
 * refresh tokens behind a session, the settings table, the audit log, and the
 * cross-cutting support (time, translation, redaction, resilience).
 */
class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Factories stay flat in database/factories even though models now live
        // in app/Modules/<Domain>/Models, so a model's factory is still found by
        // its class name alone.
        Factory::guessFactoryNamesUsing(
            fn (string $modelName): string => 'Database\\Factories\\'.class_basename($modelName).'Factory',
        );
    }
}
