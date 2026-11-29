<?php

use App\Modules\Core\Support\CircuitBreaker;
use App\Modules\Core\Support\FailoverRepository;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;

class BrokenCacheStore extends Repository
{
    public function __construct()
    {
        parent::__construct(new ArrayStore);
    }

    public function get($key, $default = null): mixed
    {
        throw new RuntimeException('redis is down');
    }

    public function put($key, $value, $ttl = null): bool
    {
        throw new RuntimeException('redis is down');
    }
}

it('serves reads and writes from the fallback while the primary keeps failing', function () {
    $fallback = new Repository(new ArrayStore);
    $breaker = new CircuitBreaker(threshold: 2, cooldownSeconds: 30);

    $cache = new FailoverRepository(fn () => new BrokenCacheStore, fn () => $fallback, $breaker);

    expect($cache->put('settings.all', ['a' => 1]))->toBeTrue()
        ->and($cache->get('settings.all'))->toBe(['a' => 1])
        ->and($breaker->isOpen())->toBeTrue();
});
