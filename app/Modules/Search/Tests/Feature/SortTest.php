<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E7-05: sorting
|--------------------------------------------------------------------------
|
| Newest, price either way, and the ads with the most good reviews. A price
| sort keeps ads without a price at the end, and the review sort counts four
| and five star reviews, breaking a tie on the average.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

function sortedIds(string $sort): array
{
    $response = withAuth([])->getJson('/api/v1/search?sort='.$sort.'&category_id='.test()->category->getKey());

    $response->assertOk();

    return collect($response->json('data'))->pluck('id')->all();
}

function reviewed(Ad $ad, int $reviews, int $good, float $average): Ad
{
    $ad->forceFill([
        'reviews_count' => $reviews,
        'good_reviews_count' => $good,
        'rating_avg' => $average,
    ])->save();

    return $ad->refresh();
}

it('sorts by newest', function () {
    $old = liveSearchAd($this->adminHeaders, $this->category);
    $old->forceFill(['published_at' => '2026-11-01 10:00:00'])->save();

    $new = liveSearchAd($this->adminHeaders, $this->category);
    $new->forceFill(['published_at' => '2026-11-20 10:00:00'])->save();

    expect(sortedIds('newest'))->toBe([$new->getKey(), $old->getKey()]);
});

it('sorts by price and keeps ads without a price at the end', function () {
    $dear = liveSearchAd($this->adminHeaders, $this->category, ['price' => 900000]);
    $cheap = liveSearchAd($this->adminHeaders, $this->category, ['price' => 100000]);
    $noPrice = liveSearchAd($this->adminHeaders, $this->category);

    expect(sortedIds('price_asc'))->toBe([$cheap->getKey(), $dear->getKey(), $noPrice->getKey()])
        ->and(sortedIds('price_desc'))->toBe([$dear->getKey(), $cheap->getKey(), $noPrice->getKey()]);
});

it('sorts by the most good reviews, and a higher average wins a tie', function () {
    $few = reviewed(liveSearchAd($this->adminHeaders, $this->category), 3, 3, 5.0);
    $manyLower = reviewed(liveSearchAd($this->adminHeaders, $this->category), 10, 10, 4.5);
    $manyHigher = reviewed(liveSearchAd($this->adminHeaders, $this->category), 12, 10, 4.8);

    expect(sortedIds('top'))->toBe([$manyHigher->getKey(), $manyLower->getKey(), $few->getKey()]);
});

it('does not let one five star review beat many good reviews', function () {
    $single = reviewed(liveSearchAd($this->adminHeaders, $this->category), 1, 1, 5.0);
    $steady = reviewed(liveSearchAd($this->adminHeaders, $this->category), 12, 9, 4.6);

    expect(sortedIds('top'))->toBe([$steady->getKey(), $single->getKey()]);
});

it('sends the review counts to the search engine with the ad', function () {
    $ad = reviewed(liveSearchAd($this->adminHeaders, $this->category), 12, 9, 4.6);

    $document = $ad->refresh()->toSearchableArray();

    expect($document['reviews_count'])->toBe(12)
        ->and($document['good_reviews_count'])->toBe(9)
        ->and($document['rating_avg'])->toBe(4.6);
});

it('refuses a sort the platform does not offer', function () {
    withAuth([])->getJson('/api/v1/search?sort=cheapest')
        ->assertStatus(422)
        ->assertJsonValidationErrors('sort');
});
