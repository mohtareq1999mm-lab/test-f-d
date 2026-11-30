<?php

namespace App\Modules\Coupons\Actions;

use App\Modules\Core\Support\BusinessClock;
use Carbon\CarbonImmutable;

class EndOfDay
{
    public function __construct(
        private readonly BusinessClock $clock,
    ) {}

    public function execute(string $date): CarbonImmutable
    {
        return $this->clock->toUtc(CarbonImmutable::parse($date)->toDateString().' 23:59:59');
    }
}
