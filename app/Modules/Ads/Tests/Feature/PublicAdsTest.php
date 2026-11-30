<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-07: what a visitor sees
|--------------------------------------------------------------------------
|
| No account, no unpublished words: the list carries live ads only, a parent
| category or location brings its whole branch, and the address in front of an
| ad is its id plus the title, with old links still landing on the ad.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();

    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

function publishedAd(array $headers, Category $category, array $overrides = []): Ad
{
    $owner = User::factory()->create();
    $ad = submitAd(authHeaders($owner), $category, $overrides);

    withAuth($headers)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    return $ad->refresh();
}

it('lists a live ad and leaves a pending one out', function () {
    publishedAd($this->adminHeaders, $this->category);

    submitAd(authHeaders(User::factory()->create()), $this->category);

    $response = withAuth([])->getJson('/api/v1/ads')->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('meta.total'))->toBe(1);
});

it('shows the whole branch under a parent category', function () {
    $parent = Category::create(['name' => ['ar' => 'عقارات'], 'slug' => 'properties']);

    $child = adCategory('apartments');
    $child->forceFill(['parent_id' => $parent->getKey()])->save();

    publishedAd($this->adminHeaders, $child);

    withAuth([])->getJson('/api/v1/ads?category_id='.$parent->getKey())->assertOk()->assertJsonCount(1, 'data');
    withAuth([])->getJson('/api/v1/ads?category_id='.$child->getKey())->assertOk()->assertJsonCount(1, 'data');
});

it('shows the whole branch under a parent location', function () {
    $governorate = Location::create(['name' => ['ar' => 'الجيزة'], 'slug' => 'giza']);
    $district = Location::create(['name' => ['ar' => 'الدقي'], 'slug' => 'dokki', 'parent_id' => $governorate->getKey()]);

    publishedAd($this->adminHeaders, $this->category, ['location_id' => $district->getKey()]);

    withAuth([])->getJson('/api/v1/ads?location_id='.$governorate->getKey())->assertOk()->assertJsonCount(1, 'data');
    withAuth([])->getJson('/api/v1/ads?location_id='.$district->getKey())->assertOk()->assertJsonCount(1, 'data');
});

it('searches the title the buyer reads', function () {
    publishedAd($this->adminHeaders, $this->category);

    withAuth([])->getJson('/api/v1/ads?q='.urlencode('شقة'))->assertOk()->assertJsonCount(1, 'data');
    withAuth([])->getJson('/api/v1/ads?q='.urlencode('دراجة'))->assertOk()->assertJsonCount(0, 'data');
});

it('pages the list', function () {
    publishedAd($this->adminHeaders, $this->category);
    publishedAd($this->adminHeaders, $this->category);

    $response = withAuth([])->getJson('/api/v1/ads?per_page=1')->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('meta.total'))->toBe(2)
        ->and($response->json('meta.last_page'))->toBe(2);
});

it('shows an ad at its readable address', function () {
    $ad = publishedAd($this->adminHeaders, $this->category);

    $response = withAuth([])->getJson('/api/v1/ads/'.$ad->address())->assertOk();

    expect($response->json('data.id'))->toBe($ad->getKey())
        ->and($response->json('data.title.ar'))->toBe('شقة للإيجار')
        ->and($ad->address())->toBe($ad->getKey().'-شقة-للإيجار');
});

it('sends an old address on to the current one', function () {
    $ad = publishedAd($this->adminHeaders, $this->category);

    withAuth([])
        ->getJson('/api/v1/ads/'.$ad->getKey().'-عنوان-قديم')
        ->assertStatus(301)
        ->assertRedirect('/api/v1/ads/'.$ad->address());
});

it('does not show an ad that is not live', function () {
    $ad = submitAd(authHeaders(User::factory()->create()), $this->category);

    withAuth([])->getJson('/api/v1/ads/'.$ad->address())->assertNotFound();
});
