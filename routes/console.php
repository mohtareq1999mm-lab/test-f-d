<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled work
|--------------------------------------------------------------------------
|
| Expiry and the permanent removal of deleted ads run on their own, so an ad
| never outlives its duration because nobody opened the admin panel.
|
*/

Schedule::command('ads:expire')->everyTenMinutes()->withoutOverlapping();
Schedule::command('queue:sync')->everyTenMinutes()->withoutOverlapping();
Schedule::command('queue:rotate')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('ads:purge')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('subscriptions:remind')->dailyAt('09:00')->timezone(config('core.timezone'))->withoutOverlapping();
Schedule::command('subscriptions:expire')->dailyAt('00:05')->timezone(config('core.timezone'))->withoutOverlapping();
