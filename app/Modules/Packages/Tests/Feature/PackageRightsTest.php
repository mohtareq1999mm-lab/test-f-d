<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E4-02 and E4-03: package rights and restricted categories
|--------------------------------------------------------------------------
|
| Rights belong to the package and apply only while its subscription runs. A
| restricted category closes its whole branch and is opened by a package that
| lists it (or one of its parents).
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->owner = User::factory()->create();
    $this->ownerHeaders = authHeaders($this->owner);
});

it('closes a restricted category and its whole branch to free ads', function () {
    $parent = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars-restricted', 'is_restricted' => true]);

    $child = adCategory('cars-child');
    $child->forceFill(['parent_id' => $parent->getKey()])->save();

    withAuth($this->ownerHeaders)
        ->postJson('/api/v1/my/ads', adPayload($child))
        ->assertStatus(422)
        ->assertJsonValidationErrors('category_id');
});

it('opens the restricted branch to a package that lists its parent', function () {
    $parent = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars-restricted', 'is_restricted' => true]);

    $child = adCategory('cars-child');
    $child->forceFill(['parent_id' => $parent->getKey()])->save();

    $package = adPackage(['category_ids' => [$parent->getKey()]]);
    adSubscription($this->owner, $package);

    $ad = submitAd($this->ownerHeaders, $child, ['funding' => 'package']);

    expect($ad->funding_source->value)->toBe('package')
        ->and($ad->subscription_id)->not->toBeNull()
        ->and($ad->package_slot_id)->toBe($package->slots()->orderBy('position')->first()->getKey());
});

it('refuses a package that does not unlock the restricted category', function () {
    $restricted = Category::create(['name' => ['ar' => 'وظائف'], 'slug' => 'jobs', 'is_restricted' => true]);

    adSubscription($this->owner, adPackage());

    withAuth($this->ownerHeaders)
        ->postJson('/api/v1/my/ads', adPayload($restricted, ['funding' => 'package']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('funding');
});

it('gives no rights to a free ad', function () {
    $ad = submitAd($this->ownerHeaders, $this->category);

    expect($ad->rights())->toBe([
        'home_ads_count' => 0,
        'top_of_category' => false,
        'related_ads' => false,
    ]);
});

it('gives a paid ad its package rights while the subscription runs', function () {
    $package = adPackage(['home_ads_count' => 2, 'top_of_category' => true, 'related_ads' => true]);
    $subscription = adSubscription($this->owner, $package);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);

    app(SubscriptionService::class)->start($subscription);

    expect($ad->refresh()->rights())->toBe([
        'home_ads_count' => 2,
        'top_of_category' => true,
        'related_ads' => true,
    ]);
});

it('takes the rights away when the subscription ends', function () {
    $package = adPackage(['home_ads_count' => 2, 'top_of_category' => true]);
    $subscription = adSubscription($this->owner, $package);

    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);

    app(SubscriptionService::class)->start($subscription);
    app(SubscriptionService::class)->end($subscription->refresh());

    expect($ad->refresh()->rights()['top_of_category'])->toBeFalse();
});

it('shows the restricted flag on the public category tree', function () {
    Category::create(['name' => ['ar' => 'وظائف'], 'slug' => 'jobs', 'is_restricted' => true]);

    $response = withAuth([])->getJson('/api/v1/categories')->assertOk();

    expect(collect($response->json('data'))->firstWhere('slug', 'jobs')['is_restricted'])->toBeTrue();
});
