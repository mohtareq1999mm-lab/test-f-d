<?php

use App\Modules\Core\Support\CircuitBreaker;

it('opens after repeated failures and closes again after the cooldown', function () {
    $breaker = new CircuitBreaker(threshold: 3, cooldownSeconds: 30);

    expect($breaker->isOpen())->toBeFalse();

    foreach (range(1, 3) as $ignored) {
        $breaker->recordFailure();
    }

    expect($breaker->isOpen())->toBeTrue();

    $this->travel(31)->seconds();

    expect($breaker->isOpen())->toBeFalse();
});

it('resets the failure count on a success', function () {
    $breaker = new CircuitBreaker(threshold: 3, cooldownSeconds: 30);

    $breaker->recordFailure();
    $breaker->recordFailure();
    $breaker->recordSuccess();

    expect($breaker->failures())->toBe(0)
        ->and($breaker->isOpen())->toBeFalse();
});
