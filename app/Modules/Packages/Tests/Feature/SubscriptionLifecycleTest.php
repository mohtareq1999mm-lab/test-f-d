<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E4-04 and E4-05: the subscription's life and what is left in it
|--------------------------------------------------------------------------
|
| Approved first, started by the first live ad, ended when the period is over.
| Remaining ads are counted from the ads placed under it, never stored.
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

it('keeps a paid subscription approved until its first ad goes live', function () {
    $subscription = adSubscription($this->owner);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Approved)
        ->and($subscription->starts_at)->toBeNull()
        ->and($ad->expires_at)->toBeNull();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $subscription->refresh();

    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->starts_at)->not->toBeNull()
        ->and($subscription->ends_at)->not->toBeNull();
});

it('does not restart a subscription on the second ad', function () {
    $subscription = adSubscription($this->owner);

    $first = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$first->getKey()}/approve")->assertOk();

    $startedAt = $subscription->refresh()->starts_at;
    $endsAt = $subscription->ends_at;

    $this->travel(5)->days();

    $second = submitAd(authHeaders($this->owner), $this->category, ['funding' => 'package']);
    withAuth(authHeaders($this->admin))->postJson("/api/v1/admin/ads/{$second->getKey()}/approve")->assertOk();

    expect($subscription->refresh()->starts_at->equalTo($startedAt))->toBeTrue()
        ->and($subscription->ends_at->equalTo($endsAt))->toBeTrue();
});

it('counts the ads left and the end date for the advertiser', function () {
    adSubscription($this->owner);

    $before = withAuth($this->ownerHeaders)->getJson('/api/v1/my/subscriptions')->assertOk();

    expect($before->json('data.0.remaining_ads'))->toBe(3)
        ->and($before->json('data.0.status'))->toBe('approved')
        ->and($before->json('data.0.ends_on'))->toBeNull();

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $after = withAuth($this->ownerHeaders)->getJson('/api/v1/my/subscriptions')->assertOk();

    expect($after->json('data.0.remaining_ads'))->toBe(2)
        ->and($after->json('data.0.used_ads'))->toBe(1)
        ->and($after->json('data.0.ends_on'))->not->toBeNull();
});

it('stops every ad under a subscription when it ends', function () {
    $subscription = adSubscription($this->owner);

    $live = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    $paused = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$live->getKey()}/approve")->assertOk();
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$paused->getKey()}/approve")->assertOk();
    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$paused->getKey()}/pause")->assertOk();

    app(SubscriptionService::class)->end($subscription->refresh());

    expect($live->refresh()->status)->toBe(AdStatus::Expired)
        ->and($paused->refresh()->status)->toBe(AdStatus::Expired);

    withAuth([])->getJson('/api/v1/ads')->assertOk()->assertJsonCount(0, 'data');
});

it('lets a user hold subscriptions to two packages at once', function () {
    adSubscription($this->owner, adPackage(['name' => ['ar' => 'باقة أ']]));
    adSubscription($this->owner, adPackage(['name' => ['ar' => 'باقة ب']]));

    $response = withAuth($this->ownerHeaders)->getJson('/api/v1/my/subscriptions')->assertOk();

    expect($response->json('data'))->toHaveCount(2);
});
