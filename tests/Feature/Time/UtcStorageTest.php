<?php

use App\Modules\Core\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

it('stores timestamps in UTC whatever the business timezone is', function () {
    config()->set('core.timezone', 'Africa/Cairo');
    config()->set('app.timezone', 'UTC');

    // 02:30 in Cairo on the day the clocks go forward.
    Carbon::setTestNow(CarbonImmutable::parse('2026-04-23 23:30:00', 'UTC'));

    User::factory()->create(['email' => 'utc@example.com']);

    $stored = DB::table('users')->where('email', 'utc@example.com')->value('created_at');

    expect($stored)->toStartWith('2026-04-23 23:30:00');
});
