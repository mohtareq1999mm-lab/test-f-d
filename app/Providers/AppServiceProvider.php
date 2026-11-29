<?php

namespace App\Providers;

use App\Services\Coupons\CouponService;
use App\Services\Payments\Coupons\CouponGateway;
use App\Support\Categories\AdUsage;
use App\Support\Categories\NoAdsYet;
use App\Support\Config\CriticalSettings;
use App\Support\Resilience\CircuitBreaker;
use App\Support\Resilience\FailoverRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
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
        // Production and staging refuse to boot on a missing critical setting;
        // development and tests stay usable while a setting is being added.
        // A web request in production or staging refuses to serve on a missing
        // critical setting. Console runs are exempt so composer scripts and
        // queue workers can boot; the deploy script runs app:check-config.
        if ($this->app->environment('production', 'staging') && ! $this->app->runningInConsole()) {
            $this->app->make(CriticalSettings::class)->assert();
        }

        // Attempt limits: a password guess, a code request or a coupon guess
        // costs the same account more than it costs the attacker.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by($request->input('identifier').'|'.$request->ip()));

        RateLimiter::for('verification', fn (Request $request) => Limit::perMinutes(10, 5)
            ->by($request->input('identifier').'|'.$request->ip()));

        RateLimiter::for('coupon', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()?->getKey() ?? $request->ip()));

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
