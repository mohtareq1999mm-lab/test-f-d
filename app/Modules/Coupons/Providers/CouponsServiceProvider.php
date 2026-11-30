<?php

namespace App\Modules\Coupons\Providers;

use App\Modules\Core\Support\LoadsModuleRoutes;
use App\Modules\Coupons\Repositories\Contracts;
use App\Modules\Coupons\Repositories\Eloquent;
use Illuminate\Support\ServiceProvider;

/**
 * The Coupons module: the coupons a partner hands out, the batches they are
 * printed in, the usages that prove each one was spent once, and the partners
 * themselves.
 */
class CouponsServiceProvider extends ServiceProvider
{
    use LoadsModuleRoutes;

    public function register(): void
    {
        $this->app->bind(Contracts\CouponRepository::class, Eloquent\EloquentCouponRepository::class);
        $this->app->bind(Contracts\CouponBatchRepository::class, Eloquent\EloquentCouponBatchRepository::class);
        $this->app->bind(Contracts\CouponUsageRepository::class, Eloquent\EloquentCouponUsageRepository::class);
        $this->app->bind(Contracts\PartnerRepository::class, Eloquent\EloquentPartnerRepository::class);
    }

    public function boot(): void
    {
        $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
