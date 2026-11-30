<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-05: the Admin override
|--------------------------------------------------------------------------
|
| The Admin can put any live ad on the home page, even a free one, without a
| package. The placement is marked as his own decision, is not taken down when
| a subscription ends, does not count against a package, and is audited.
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

function sliderIds(): array
{
    return collect(withAuth([])->getJson('/api/v1/home')->json('data.0.ads'))->pluck('id')->all();
}

it('places a free ad by override and audits it', function () {
    $free = liveSearchAd($this->adminHeaders, $this->category);

    $response = withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-placements', [
        'ad_id' => $free->getKey(),
        'starts_at' => '2026-12-01 10:00:00',
        'ends_at' => '2026-12-01 14:00:00',
        'is_override' => true,
    ]);

    $response->assertCreated();

    expect($response->json('data.is_override'))->toBeTrue()
        ->and($response->json('data.subscription_id'))->toBeNull();

    $this->assertDatabaseHas('audit_logs', ['action' => 'home.override_placed']);

    $this->travelTo('2026-12-01 11:00:00');
    expect(sliderIds())->toBe([$free->getKey()]);
});

it('does not count an override against the package places', function () {
    $free = liveSearchAd($this->adminHeaders, $this->category);

    $owner = User::factory()->create();
    $package = adPackage(['home_ads_count' => 1, 'top_of_category' => false]);
    $subscription = adSubscription($owner, $package);
    $paid = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    app(SubscriptionService::class)->start($subscription->refresh());
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$paid->getKey()}/approve")->assertOk();

    // The override comes first and must not take the package's only place.
    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-placements', [
        'ad_id' => $free->getKey(),
        'starts_at' => '2026-12-01 10:00:00',
        'ends_at' => '2026-12-01 14:00:00',
        'is_override' => true,
    ])->assertCreated();

    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-placements', [
        'ad_id' => $paid->getKey(),
        'starts_at' => '2026-12-01 10:00:00',
        'ends_at' => '2026-12-01 14:00:00',
    ])->assertCreated();
});

it('keeps the override when the subscription ends and drops the package placement', function () {
    $free = liveSearchAd($this->adminHeaders, $this->category);

    $owner = User::factory()->create();
    $package = adPackage(['home_ads_count' => 1, 'top_of_category' => false]);
    $subscription = adSubscription($owner, $package);
    $paid = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    app(SubscriptionService::class)->start($subscription->refresh());
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$paid->getKey()}/approve")->assertOk();

    $this->travelTo('2026-12-01 11:00:00');
    $this->placementHeaders = authHeaders($this->placementAdmin);

    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-placements', [
        'ad_id' => $free->getKey(),
        'starts_at' => '2026-12-01 10:00:00',
        'ends_at' => '2026-12-31 14:00:00',
        'is_override' => true,
    ])->assertCreated();

    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-placements', [
        'ad_id' => $paid->getKey(),
        'starts_at' => '2026-12-01 10:00:00',
        'ends_at' => '2026-12-31 14:00:00',
    ])->assertCreated();

    // Both placed at the same hour, so the newest placement comes first.
    expect(sliderIds())->toBe([$paid->getKey(), $free->getKey()]);

    app(SubscriptionService::class)->end($subscription->refresh());

    expect(sliderIds())->toBe([$free->getKey()]);
});

it('refuses an override of an ad a visitor cannot see', function () {
    $pending = submitAd(authHeaders(User::factory()->create()), $this->category);

    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-placements', [
        'ad_id' => $pending->getKey(),
        'starts_at' => '2026-12-01 10:00:00',
        'ends_at' => '2026-12-01 14:00:00',
        'is_override' => true,
    ])->assertStatus(422)->assertJsonValidationErrors('ad_id');
});
