<?php

namespace App\Modules\Packages\Actions;

use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Models\Package;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The period runs from the business date the subscription started.
 */
class PeriodEnd
{
    public function __construct(
        private readonly BusinessClock $clock,
    ) {}

    public function execute(Package $package, ?CarbonInterface $start): ?CarbonInterface
    {
        if ($start === null) {
            return null;
        }

        $date = $this->clock->businessDate($start);

        return CarbonImmutable::parse($date, $this->clock->timezone())
            ->addDays($package->period_days)
            ->setTime(23, 59, 59)
            ->setTimezone('UTC');
    }
}
