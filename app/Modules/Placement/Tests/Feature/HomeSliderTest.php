<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-04: the home slider
|--------------------------------------------------------------------------
|
| A package says how many of its ads may be on the home page. The Admin places
| one from an hour to an hour, and the placement ends when the subscription
| does, even if its own end is later.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
    $this->placementAdmin = placementAdmin();
    $this->placementHeaders = authHeaders($this->placementAdmin);

    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-sections', [
        'type' => 'ads_slider',
        'title' => ['ar' => 'إعلانات مميزة'],
    ])->assertCreated();
});

function sliderAds(): array
{
    return withAuth([])->getJson('/api/v1/home')->json('data.0.ads') ?? [];
}

function placeAd(array $headers, $ad, string $startsAt = '2026-12-01 10:00:00', string $endsAt = '2026-12-01 12:00:00', bool $override = false)
{
    return withAuth($headers)->postJson('/api/v1/admin/home-placements', [
        'ad_id' => $ad->getKey(),
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'is_override' => $override,
    ]);
}

it('lists only the paid ads whose package still has room', function () {
    $owner = User::factory()->create();
    $package = adPackage(['home_ads_count' => 1, 'top_of_category' => false]);
    $subscription = adSubscription($owner, $package);

    $paid = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    app(SubscriptionService::class)->start($subscription->refresh());
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$paid->getKey()}/approve")->assertOk();

    $free = liveSearchAd($this->adminHeaders, $this->category);

    $eligible = withAuth($this->placementHeaders)->getJson('/api/v1/admin/home-placements/eligible');

    $eligible->assertOk();

    expect(collect($eligible->json('data'))->pluck('id')->all())->toBe([$paid->getKey()])
        ->and($free->getKey())->not->toBeIn(collect($eligible->json('data'))->pluck('id')->all());
});

it('places an ad from an hour to an hour and refuses a second one when the package is full', function () {
    $owner = User::factory()->create();
    $package = adPackage(['home_ads_count' => 1, 'top_of_category' => false]);
    $subscription = adSubscription($owner, $package);

    $first = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    app(SubscriptionService::class)->start($subscription->refresh());
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$first->getKey()}/approve")->assertOk();

    $second = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$second->getKey()}/approve")->assertOk();

    $placement = placeAd($this->placementHeaders, $first, '2026-12-01 10:30:00', '2026-12-01 12:30:00');

    $placement->assertCreated();

    expect($placement->json('data.starts_at'))->toContain('2026-12-01T10:00:00')
        ->and($placement->json('data.ends_at'))->toContain('2026-12-01T12:00:00');

    placeAd($this->placementHeaders, $second)
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad_id');
});

it('shows the placed ad on the slider only inside its hours', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['home_ads_count' => 1, 'top_of_category' => false]));

    placeAd($this->placementHeaders, $ad, '2026-12-01 10:00:00', '2026-12-01 12:00:00')->assertCreated();

    $this->travelTo('2026-12-01 09:00:00');
    expect(sliderAds())->toBe([]);

    $this->travelTo('2026-12-01 11:00:00');
    expect(collect(sliderAds())->pluck('id')->all())->toBe([$ad->getKey()]);

    $this->travelTo('2026-12-01 13:00:00');
    expect(sliderAds())->toBe([]);
});

it('ends the placement when the subscription ends, even before its own end', function () {
    $owner = User::factory()->create();
    $package = adPackage(['home_ads_count' => 1, 'top_of_category' => false]);
    $subscription = adSubscription($owner, $package);

    $ad = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    app(SubscriptionService::class)->start($subscription->refresh());
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $this->travelTo('2026-12-01 11:00:00');

    // The token minted before the jump has expired; the request states who it is
    // with a fresh one.
    $this->placementHeaders = authHeaders($this->placementAdmin);

    placeAd($this->placementHeaders, $ad, '2026-12-01 10:00:00', '2026-12-31 12:00:00')->assertCreated();

    expect(collect(sliderAds())->pluck('id')->all())->toBe([$ad->getKey()]);

    app(SubscriptionService::class)->end($subscription->refresh());

    expect(sliderAds())->toBe([]);
});

it('keeps the slider in the order the Admin set, newest first by default', function () {
    $older = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['home_ads_count' => 2, 'top_of_category' => false]));
    $newer = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['home_ads_count' => 2, 'top_of_category' => false]));

    $older->forceFill(['published_at' => '2026-11-01 10:00:00'])->save();
    $newer->forceFill(['published_at' => '2026-11-20 10:00:00'])->save();

    $olderPlacement = placeAd($this->placementHeaders, $older, '2026-12-01 10:00:00', '2026-12-31 12:00:00');
    $olderPlacement->assertCreated();
    $newerPlacement = placeAd($this->placementHeaders, $newer, '2026-12-01 10:00:00', '2026-12-31 12:00:00');
    $newerPlacement->assertCreated();

    $this->travelTo('2026-12-02 10:00:00');

    expect(collect(sliderAds())->pluck('id')->all())->toBe([$newer->getKey(), $older->getKey()]);

    withAuth(authHeaders($this->placementAdmin))->patchJson('/api/v1/admin/home-placements/'.$olderPlacement->json('data.id'), ['position' => 1])
        ->assertOk();

    expect(collect(sliderAds())->pluck('id')->all())->toBe([$older->getKey(), $newer->getKey()]);
});

it('refuses a placement whose end is not after its start', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['home_ads_count' => 1, 'top_of_category' => false]));

    placeAd($this->placementHeaders, $ad, '2026-12-01 12:00:00', '2026-12-01 10:00:00')
        ->assertStatus(422)
        ->assertJsonValidationErrors('ends_at');
});
