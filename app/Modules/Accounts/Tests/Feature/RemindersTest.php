<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Models\SubscriptionReminder;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E10-05: the reminder schedule
|--------------------------------------------------------------------------
|
| One reminder per subscription and milestone. Running the job twice sends
| nothing twice, and the milestones are Cairo dates.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->package = adPackage();
});

function subscriptionEnding(User $user, string $endsAt): Subscription
{
    $subscription = app(SubscriptionService::class)->create($user, test()->package, SubscriptionSource::Payment);

    app(SubscriptionService::class)->start($subscription->refresh());

    $subscription->forceFill(['ends_at' => Carbon::parse($endsAt, 'UTC')])->save();

    return $subscription->refresh();
}

it('sends the week reminder once, however many times the job runs', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Africa/Cairo'));

    $user = User::factory()->create();
    subscriptionEnding($user, '2026-12-09 12:00');

    $this->artisan('subscriptions:remind')->assertSuccessful();
    $this->artisan('subscriptions:remind')->assertSuccessful();

    expect(SubscriptionReminder::count())->toBe(1)
        ->and(SubscriptionReminder::firstOrFail()->milestone)->toBe('d7')
        ->and($user->notifications()->count())->toBe(1);
});

it('sends the day reminder and then the ended one', function () {
    $user = User::factory()->create();
    subscriptionEnding($user, '2026-12-10 12:00');

    $this->travelTo(Carbon::parse('2026-12-09 09:00', 'Africa/Cairo'));
    $this->artisan('subscriptions:remind')->assertSuccessful();

    expect(SubscriptionReminder::where('milestone', 'd1')->count())->toBe(1);

    $this->travelTo(Carbon::parse('2026-12-11 09:00', 'Africa/Cairo'));
    $this->artisan('subscriptions:remind')->assertSuccessful();

    expect(SubscriptionReminder::where('milestone', 'ended')->count())->toBe(1)
        ->and(SubscriptionReminder::count())->toBe(2);
});

it('uses Cairo dates, not UTC, to decide the milestone', function () {
    // 22:30 UTC on Dec 2 is already Dec 3 in Cairo, so an end on Dec 10 is
    // seven Cairo days away, not eight.
    $this->travelTo(Carbon::parse('2026-12-02 22:30', 'UTC'));

    $user = User::factory()->create();
    subscriptionEnding($user, '2026-12-10 00:00');

    $this->artisan('subscriptions:remind')->assertSuccessful();

    expect(SubscriptionReminder::firstOrFail()->milestone)->toBe('d7');
});

it('leaves a subscription far from its end alone', function () {
    $this->travelTo(Carbon::parse('2026-12-02 09:00', 'Africa/Cairo'));

    $user = User::factory()->create();
    subscriptionEnding($user, '2026-12-30 12:00');

    $this->artisan('subscriptions:remind')->assertSuccessful();

    expect(SubscriptionReminder::count())->toBe(0)
        ->and($user->notifications()->count())->toBe(0);
});
