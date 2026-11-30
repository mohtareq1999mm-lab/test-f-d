<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-06: related ads
|--------------------------------------------------------------------------
|
| An ad page shows other ads from the same category, but only ads whose package
| allows related ads and whose subscription still runs. The ad being viewed is
| never in its own list.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

function relatedOf($ad): array
{
    // The list is built once per ten-minute window, so a window is what shows
    // the ads added after the last one was built.
    test()->travel(11)->minutes();

    $response = withAuth([])->getJson('/api/v1/ads/'.$ad->address());

    $response->assertOk();

    return collect($response->json('data.related'))->pluck('id')->all();
}

it('shows related ads from the same category when the package allows them', function () {
    $package = adPackage(['related_ads' => true, 'top_of_category' => false, 'home_ads_count' => 0]);
    $viewed = paidLiveAd($this->adminHeaders, $this->category, null, $package);
    $other = paidLiveAd($this->adminHeaders, $this->category, null, $package);

    expect(relatedOf($viewed))->toContain($other->getKey())
        ->and(relatedOf($viewed))->not->toContain($viewed->getKey());
});

it('never shows an ad whose package does not allow related ads', function () {
    $viewed = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['related_ads' => true, 'top_of_category' => false, 'home_ads_count' => 0]));
    $without = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['related_ads' => false, 'top_of_category' => false, 'home_ads_count' => 0]));

    expect(relatedOf($viewed))->not->toContain($without->getKey());
});

it('drops the ads whose subscription ended', function () {
    $package = adPackage(['related_ads' => true, 'top_of_category' => false, 'home_ads_count' => 0]);

    $viewed = paidLiveAd($this->adminHeaders, $this->category, null, $package);

    $owner = User::factory()->create();
    $subscription = adSubscription($owner, $package);
    $ended = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    app(SubscriptionService::class)->start($subscription->refresh());
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ended->getKey()}/approve")->assertOk();

    expect(relatedOf($viewed))->toContain($ended->getKey());

    app(SubscriptionService::class)->end($subscription->refresh());

    expect(relatedOf($viewed))->not->toContain($ended->getKey());
});

it('shows six related ads at most', function () {
    $package = adPackage(['related_ads' => true, 'top_of_category' => false, 'home_ads_count' => 0]);

    $viewed = paidLiveAd($this->adminHeaders, $this->category, null, $package);

    foreach (range(1, 8) as $index) {
        paidLiveAd($this->adminHeaders, $this->category, null, $package, ['title' => ['ar' => 'إعلان '.$index]]);
    }

    expect(relatedOf($viewed))->toHaveCount(6);
});

it('keeps a free ad out of related ads', function () {
    $viewed = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['related_ads' => true, 'top_of_category' => false, 'home_ads_count' => 0]));
    $free = liveSearchAd($this->adminHeaders, $this->category);

    expect(relatedOf($viewed))->not->toContain($free->getKey());
});
