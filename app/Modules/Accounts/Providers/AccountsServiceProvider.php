<?php

namespace App\Modules\Accounts\Providers;

use App\Modules\Core\Support\LoadsModuleRoutes;
use Illuminate\Support\ServiceProvider;

/**
 * The Accounts module: signing up, signing in, the session and its refresh
 * tokens, the profile, the free places an account starts with, and the
 * account's own notifications.
 */
class AccountsServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/accounts.php', 'accounts');
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
