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
    // Redis is not running in the test environment, so the primary is down.
    config(['cache.default' => 'failover', 'queue.default' => 'failover']);

    Cache::forgetDriver('failover');
});

it('keeps caching when Redis is unreachable', function () {
    $cache = Cache::store('failover');

    expect($cache->put('settings.currency', 'EGP', 60))->toBeTrue()
        ->and($cache->get('settings.currency'))->toBe('EGP');

    // The value landed in the database store, not only in memory.
    $this->assertDatabaseHas('cache', ['key' => 'laravel-cache-settings.currency']);
});

it('keeps queueing when Redis is unreachable', function () {
    Queue::connection('failover')->push(new FailoverProbeJob);

    expect(DB::table('jobs')->count())->toBe(1);
});
