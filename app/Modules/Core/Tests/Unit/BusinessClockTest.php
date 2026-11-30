<?php

use App\Modules\Core\Support\BusinessClock;
use Carbon\CarbonImmutable;

beforeEach(function () {
    config()->set('core.timezone', 'Africa/Cairo');
});

it('turns a business wall clock time into UTC', function () {
    $clock = new BusinessClock;

    expect($clock->toUtc('2026-04-23 23:30:00')->toDateTimeString())->toBe('2026-04-23 21:30:00')
        // The day the clocks go forward the offset is +03:00, not +02:00.
        ->and($clock->toUtc('2026-04-24 02:30:00')->toDateTimeString())->toBe('2026-04-23 23:30:00');
});

it('names the business date an instant belongs to', function () {
    $clock = new BusinessClock;

    expect($clock->businessDate(CarbonImmutable::parse('2026-04-23 21:30:00', 'UTC')))->toBe('2026-04-23')
        ->and($clock->businessDate(CarbonImmutable::parse('2026-04-23 22:30:00', 'UTC')))->toBe('2026-04-24')
        ->and($clock->businessDate(CarbonImmutable::parse('2026-10-29 22:30:00', 'UTC')))->toBe('2026-10-30');
});

it('knows a daylight saving day is shorter than 24 hours', function () {
    $clock = new BusinessClock;

    $springDay = $clock->dayBounds('2026-04-24');
    $autumnDay = $clock->dayBounds('2026-10-29');
    $ordinaryDay = $clock->dayBounds('2026-06-01');

    expect($springDay['start']->toDateTimeString())->toBe('2026-04-23 22:00:00')
        ->and($springDay['end']->toDateTimeString())->toBe('2026-04-24 20:59:59')
        ->and($autumnDay['start']->toDateTimeString())->toBe('2026-10-28 21:00:00')
        ->and($autumnDay['end']->toDateTimeString())->toBe('2026-10-29 21:59:59')
        // June is inside summer time, so local midnight is three hours before UTC.
        ->and($ordinaryDay['start']->toDateTimeString())->toBe('2026-05-31 21:00:00')
        ->and($ordinaryDay['end']->toDateTimeString())->toBe('2026-06-01 20:59:59');
});

it('keeps a daily job at the same local hour across a daylight saving change', function () {
    $clock = new BusinessClock;

    // 22:00 in Cairo, before the change: 02:00 next day is +03:00.
    expect($clock->nextDaily('02:00:00', CarbonImmutable::parse('2026-04-23 20:00:00', 'UTC'))->toDateTimeString())
        ->toBe('2026-04-23 23:00:00');

    // Winter: the same local hour sits one hour later in UTC.
    expect($clock->nextDaily('02:00:00', CarbonImmutable::parse('2026-12-01 20:00:00', 'UTC'))->toDateTimeString())
        ->toBe('2026-12-02 00:00:00');
});
