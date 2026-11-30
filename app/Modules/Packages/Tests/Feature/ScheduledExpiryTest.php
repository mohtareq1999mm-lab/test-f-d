<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E4-08: expiry by itself
|--------------------------------------------------------------------------
|
| A daily job ends subscriptions whose period is over and stops their ads. It
| can run twice, run late, or run around midnight without doing damage.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->owner = User::factory()->create();
    $this->ownerHeaders = authHeaders($this->owner);

    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

it('ends a subscription whose period is over and stops its ads', function () {
    $subscription = adSubscription($this->owner);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $this->travel(31)->days();

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Ended)
        ->and($subscription->ended_at)->not->toBeNull()
        ->and($ad->refresh()->status)->toBe(AdStatus::Expired);
});

it('does nothing the second time it runs', function () {
    $subscription = adSubscription($this->owner);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $this->travel(31)->days();

    $this->artisan('subscriptions:expire')->assertSuccessful();
    $endedAt = $subscription->refresh()->ended_at;

    $this->artisan('subscriptions:expire')
        ->expectsOutputToContain('Ended 0 subscription(s).')
        ->assertSuccessful();

    expect($subscription->refresh()->ended_at->equalTo($endedAt))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'subscription.ended')->count())->toBe(1);
});

it('leaves a running subscription alone', function () {
    $subscription = adSubscription($this->owner);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $this->travel(10)->days();

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
        ->and($ad->refresh()->status)->toBe(AdStatus::Live);
});

it('ends a subscription the job missed by a day', function () {
    $subscription = adSubscription($this->owner);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $this->travel(40)->days();

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Ended);
});

it('ends at the business midnight and not before it', function () {
    $subscription = adSubscription($this->owner);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    // The period ends at 23:59:59 Cairo on the last day.
    $subscription->refresh()->forceFill(['ends_at' => now()->addHour()])->save();

    $this->travel(30)->minutes();

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Active);

    $this->travel(45)->minutes();

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Ended);
});
