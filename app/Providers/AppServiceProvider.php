<?php

namespace App\Providers;

use App\Services\Payments\Coupons\CouponGateway;
use App\Services\Payments\Coupons\NoCoupons;
use App\Support\Categories\AdUsage;
use App\Support\Categories\NoAdsYet;
use App\Support\Resilience\CircuitBreaker;
use App\Support\Resilience\FailoverRepository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AdUsage::class, NoAdsYet::class);

        // Coupons are Epic 6; until then a code is refused rather than accepted
        // without a discount.
        $this->app->bind(CouponGateway::class, NoCoupons::class);
    }

    public function boot(): void
    {
        // Redis is the primary cache; when it fails the database store takes
        // over behind a circuit breaker instead of taking the platform down.
        Cache::extend('failover', function (Application $app) {
            $config = $app['config']->get('cache.stores.failover');

            return new FailoverRepository(
                fn () => $app['cache']->store($config['primary']),
                fn () => $app['cache']->store($config['fallback']),
                new CircuitBreaker,
            );
        });
    }
}
