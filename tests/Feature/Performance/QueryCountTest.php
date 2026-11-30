<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Query counts
|--------------------------------------------------------------------------
|
| A public list must cost the same number of queries for three ads as for
| nine. A count that grows with the rows is an N+1 problem: it is fine on a
| laptop and slow on a real table. Each list also has a fixed ceiling, so a
| new query added by accident shows up in review.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->adminHeaders = authHeaders(adAdmin());
});

function queriesFor(string $uri): int
{
    // One warm-up request fills the caches (settings, routes), so the count
    // is what a steady request costs.
    test()->getJson($uri)->assertOk();

    forgetGuards();
    DB::flushQueryLog();
    DB::enableQueryLog();

    test()->getJson($uri)->assertOk();

    $count = count(DB::getQueryLog());

    DB::disableQueryLog();

    return $count;
}

function addLiveAds(int $count): void
{
    foreach (range(1, $count) as $i) {
        liveSearchAd(test()->adminHeaders, test()->category, ['model' => "model-$i", 'price' => 1000 * $i]);
    }
}

dataset('public lists', [
    'ad list' => ['/api/v1/ads', 20],
    'search with keyword' => ['/api/v1/search?q=%D9%83%D9%88%D8%B1%D9%88%D9%84%D8%A7', 20],
    'category page' => [fn () => '/api/v1/search?category_id='.test()->category->getKey(), 20],
    'home' => ['/api/v1/home', 30],
    'category tree' => ['/api/v1/categories', 10],
]);

it('does not run more queries when the list has more ads', function (string|Closure $uri, int $ceiling) {
    $uri = $uri instanceof Closure ? $uri() : $uri;

    addLiveAds(3);
    $few = queriesFor($uri);

    addLiveAds(6);
    $many = queriesFor($uri);

    expect($many)->toBe($few)
        ->and($many)->toBeLessThanOrEqual($ceiling);
})->with('public lists');
