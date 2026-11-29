<?php

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class FailoverProbeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        //
    }
}

beforeEach(function () {
    // Redis leads and is not running here, so every call meets a dead primary
    // and the breaker has to hand the work to the database.
    config([
        'cache.default' => 'failover',
        'queue.default' => 'failover',
        'cache.stores.failover.primary' => 'redis',
    ]);

    Cache::forgetDriver('failover');
});

it('keeps caching when Redis is unreachable', function () {
    $cache = Cache::store('failover');

    expect($cache->put('settings.currency', 'EGP', 60))->toBeTrue()
        ->and($cache->get('settings.currency'))->toBe('EGP');

    // The value landed in the database store, not only in memory.
    $this->assertDatabaseHas('cache', ['key' => 'laravel-cache-settings.currency']);

    // The next call still works: the breaker is open and the database serves.
    expect($cache->get('settings.currency'))->toBe('EGP');
});

it('keeps the fallback as the last link of the chain', function () {
    expect(config('cache.stores.failover.fallback'))->toBe('database')
        ->and(config('queue.connections.failover.connections'))->toContain('database');
});

it('keeps queueing when Redis is unreachable', function () {
    Queue::connection('failover')->push(new FailoverProbeJob);

    expect(DB::table('jobs')->count())->toBe(1);
});
