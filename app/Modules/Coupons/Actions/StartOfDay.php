<?php

namespace App\Modules\Coupons\Actions;

use App\Modules\Core\Support\BusinessClock;
use Carbon\CarbonImmutable;

/**
 * The Admin picks calendar dates in business time: the batch starts at the
 * beginning of its first day and ends at the end of its last day.
 */
class StartOfDay
{
    public function __construct(
        private readonly BusinessClock $clock,
    ) {}

    public function execute(string $date): CarbonImmutable
    {
        return $this->clock->toUtc(CarbonImmutable::parse($date)->toDateString().' 00:00:00');
    }
}
