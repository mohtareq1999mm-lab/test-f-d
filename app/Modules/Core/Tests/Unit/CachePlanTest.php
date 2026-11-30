<?php

use App\Modules\Core\Support\CachePlan;

it('leads with redis when a redis server is configured', function () {
    expect(CachePlan::primary('127.0.0.1'))->toBe('redis')
        ->and(CachePlan::queueConnections('127.0.0.1'))->toBe(['redis', 'database']);
});

it('starts on the database when there is no redis server', function () {
    expect(CachePlan::primary(null))->toBe('database')
        ->and(CachePlan::primary(''))->toBe('database')
        ->and(CachePlan::primary('   '))->toBe('database')
        ->and(CachePlan::queueConnections(null))->toBe(['database']);
});
