<?php

namespace App\Providers;

use App\Services\Coupons\CouponService;
use App\Services\Payments\Coupons\CouponGateway;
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

        // A purchase request checks, holds and spends its coupon through this
        // one door, so the payment flow never reads a coupon table itself.
        $this->app->bind(CouponGateway::class, CouponService::class);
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
