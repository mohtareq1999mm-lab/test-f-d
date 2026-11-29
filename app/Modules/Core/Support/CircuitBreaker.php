<?php

namespace App\Modules\Core\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Stops hammering a dependency that is failing. After a number of failures in a
 * row the breaker opens and callers go straight to the fallback; after the
 * cooldown it lets one call through to see whether the dependency recovered.
 */
class CircuitBreaker
{
    private int $failures = 0;

    private ?CarbonInterface $openedAt = null;

    public function __construct(
        private readonly int $threshold = 5,
        private readonly int $cooldownSeconds = 30,
    ) {}

    public function isOpen(): bool
    {
        if ($this->openedAt === null) {
            return false;
        }

        if (CarbonImmutable::now()->diffInSeconds($this->openedAt, true) >= $this->cooldownSeconds) {
            // Half open: the next call decides whether the dependency is back.
            $this->openedAt = null;
            $this->failures = 0;

            return false;
        }

        return true;
    }

    public function recordFailure(): void
    {
        $this->failures++;

        if ($this->failures >= $this->threshold) {
            $this->openedAt = CarbonImmutable::now();
        }
    }

    public function recordSuccess(): void
    {
        $this->failures = 0;
        $this->openedAt = null;
    }

    public function failures(): int
    {
        return $this->failures;
    }
}
