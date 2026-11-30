<?php

namespace App\Modules\Core\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeZone;

/**
 * One rule for time: timestamps are stored in UTC, and every business date
 * (expiry, package duration, reminders, daily counters) is calculated in the
 * single timezone configured for the platform, never with a fixed offset. The
 * timezone comes from configuration so daylight saving is handled by the
 * timezone database rather than by arithmetic on hours.
 */
class BusinessClock
{
    public function timezone(): DateTimeZone
    {
        return new DateTimeZone(config('core.timezone'));
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }

    public function businessNow(?CarbonInterface $instant = null): CarbonImmutable
    {
        return CarbonImmutable::instance($instant ?? $this->now())->setTimezone($this->timezone());
    }

    /**
     * The business date an instant belongs to, as Y-m-d in the business zone.
     */
    public function businessDate(?CarbonInterface $instant = null): string
    {
        return $this->businessNow($instant)->toDateString();
    }

    /**
     * A wall clock time written by an admin in the business zone, as UTC.
     */
    public function toUtc(string $businessDateTime): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', $businessDateTime, $this->timezone())
            ->setTimezone('UTC');
    }

    /**
     * The UTC instants that bound a business day. The length is not always 24
     * hours: it is 23 or 25 on the days a daylight saving change happens.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function dayBounds(string $businessDate): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $businessDate.' 00:00:00', $this->timezone());

        // The next day is built from the calendar date and then moved to its
        // first instant, so a day that starts by skipping an hour still ends
        // where the following day begins.
        $nextStart = CarbonImmutable::parse($businessDate, $this->timezone())
            ->addDay()
            ->startOfDay();

        return [
            'start' => $start->setTimezone('UTC'),
            'end' => $nextStart->subMicrosecond()->setTimezone('UTC'),
        ];
    }

    /**
     * The next time the business clock reads this wall clock time, as UTC. Used
     * by daily jobs so they run at the same local hour across a DST change.
     */
    public function nextDaily(string $time, ?CarbonInterface $after = null): CarbonImmutable
    {
        $local = $this->businessNow($after);
        $candidate = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $local->toDateString().' '.$time, $this->timezone());

        if ($candidate->lessThanOrEqualTo($local)) {
            $candidate = $candidate->addDay();
        }

        return $candidate->setTimezone('UTC');
    }
}
