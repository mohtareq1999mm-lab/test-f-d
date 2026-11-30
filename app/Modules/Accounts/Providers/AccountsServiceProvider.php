<?php

namespace App\Modules\Accounts\Providers;

use App\Modules\Accounts\Repositories\Contracts\FreeGrantRepository;
use App\Modules\Accounts\Repositories\Contracts\FreePlaceRepository;
use App\Modules\Accounts\Repositories\Contracts\RefreshTokenRepository;
use App\Modules\Accounts\Repositories\Contracts\RoleRepository;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Accounts\Repositories\Contracts\VerificationCodeRepository;
use App\Modules\Accounts\Repositories\Eloquent\EloquentFreeGrantRepository;
use App\Modules\Accounts\Repositories\Eloquent\EloquentFreePlaceRepository;
use App\Modules\Accounts\Repositories\Eloquent\EloquentRefreshTokenRepository;
use App\Modules\Accounts\Repositories\Eloquent\EloquentRoleRepository;
use App\Modules\Accounts\Repositories\Eloquent\EloquentUserRepository;
use App\Modules\Accounts\Repositories\Eloquent\EloquentVerificationCodeRepository;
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

        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(FreePlaceRepository::class, EloquentFreePlaceRepository::class);
        $this->app->bind(FreeGrantRepository::class, EloquentFreeGrantRepository::class);
        $this->app->bind(RefreshTokenRepository::class, EloquentRefreshTokenRepository::class);
        $this->app->bind(VerificationCodeRepository::class, EloquentVerificationCodeRepository::class);
        $this->app->bind(RoleRepository::class, EloquentRoleRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
