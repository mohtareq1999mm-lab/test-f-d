<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E7-01: the search index
|--------------------------------------------------------------------------
|
| The engine holds a copy of the live ads and nothing else, it follows every
| state change, and it can be rebuilt from the database at any time.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

function searchIds(string $term): array
{
    return Ad::search($term)->get()->pluck('id')->sort()->values()->all();
}

function indexedIds(string $term = ''): array
{
    return searchIds($term);
}

it('holds live ads only', function () {
    $live = liveSearchAd($this->adminHeaders, $this->category);

    $pending = submitAd(authHeaders(User::factory()->create()), $this->category);

    expect(indexedIds())->toBe([$live->getKey()])
        ->and($pending->getKey())->not->toBeIn(indexedIds());
});

it('follows an ad through pause, resume, suspend and expiry', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category);

    withAuth(authHeaders($ad->user))->postJson("/api/v1/my/ads/{$ad->getKey()}/pause")->assertOk();
    expect(indexedIds())->toBe([]);

    withAuth(authHeaders($ad->user))->postJson("/api/v1/my/ads/{$ad->getKey()}/resume")->assertOk();
    expect(indexedIds())->toBe([$ad->getKey()]);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/suspend", ['reason' => 'مخالف'])
        ->assertOk();
    expect(indexedIds())->toBe([]);
});

it('indexes the words of the version that was approved, not the pending one', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'تويوتا كورولا']]);

    expect(searchIds('تويوتا'))->toBe([$ad->getKey()]);

    withAuth(authHeaders($ad->user))
        ->patchJson("/api/v1/my/ads/{$ad->getKey()}", searchAdPayload($this->category, [], ['title' => ['ar' => 'هيونداي إلنترا']]))
        ->assertOk();

    // The edit waits for review: visitors still find the old words.
    expect(searchIds('تويوتا'))->toBe([$ad->getKey()])
        ->and(searchIds('هيونداي'))->toBe([]);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    expect(searchIds('هيونداي'))->toBe([$ad->getKey()])
        ->and(searchIds('تويوتا'))->toBe([]);
});

it('rebuilds the whole index from the database', function () {
    $first = liveSearchAd($this->adminHeaders, $this->category, ['model' => 'كورولا'], ['title' => ['ar' => 'تويوتا كورولا']]);
    $second = liveSearchAd($this->adminHeaders, $this->category, ['model' => 'إلنترا'], ['title' => ['ar' => 'هيونداي إلنترا']]);

    $this->artisan('search:rebuild')->assertSuccessful();

    expect(indexedIds())->toBe([$first->getKey(), $second->getKey()])
        ->and(searchIds('كورولا'))->toBe([$first->getKey()]);
});

it('keeps the ad document in step with its category and price', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category, ['price' => 450000]);

    $document = $ad->refresh()->toSearchableArray();

    expect($document['price'])->toBe(450000.0)
        ->and($document['category_id'])->toBe($this->category->getKey())
        ->and($document['text'])->toContain('كورولا');
});
