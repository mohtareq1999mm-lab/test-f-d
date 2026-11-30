<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E7-04: category page order
|--------------------------------------------------------------------------
|
| A category page shows what the Admin pinned, then the ads someone paid to
| put in the queue, then free ads, newest first inside each group. A keyword
| search never uses that order.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

function pageIds(array $query = []): array
{
    $response = withAuth([])->getJson('/api/v1/ads?'.http_build_query($query));

    $response->assertOk();

    return collect($response->json('data'))->pluck('id')->all();
}

function paidAd(array $adminHeaders, $category, ?int $rank, string $title, string $publishedAt): Ad
{
    $ad = liveSearchAd($adminHeaders, $category, [], ['title' => ['ar' => $title]]);

    $ad->forceFill([
        'funding_source' => AdFunding::Package,
        'queue_rank' => $rank,
        'published_at' => $publishedAt,
    ])->save();

    return $ad->refresh();
}

it('shows pinned ads, then the paid queue, then free ads, newest first', function () {
    $freeOlder = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'قديم']]);
    $freeOlder->forceFill(['published_at' => '2026-11-01 10:00:00'])->save();

    $freeNewer = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'جديد']]);
    $freeNewer->forceFill(['published_at' => '2026-11-20 10:00:00'])->save();

    $paidSecond = paidAd($this->adminHeaders, $this->category, 2, 'مدفوع ثاني', '2026-11-02 10:00:00');
    $paidFirst = paidAd($this->adminHeaders, $this->category, 1, 'مدفوع أول', '2026-11-03 10:00:00');

    $pinned = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'مثبت']]);
    $pinned->forceFill(['is_pinned' => true, 'published_at' => '2026-10-01 10:00:00'])->save();

    expect(pageIds(['category_id' => $this->category->getKey()]))->toBe([
        $pinned->getKey(),
        $paidFirst->getKey(),
        $paidSecond->getKey(),
        $freeNewer->getKey(),
        $freeOlder->getKey(),
    ]);
});

it('ignores the queue when the visitor searched by a word', function () {
    $freeNewer = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'كامري جديدة']]);
    $freeNewer->forceFill(['published_at' => '2026-11-20 10:00:00'])->save();

    $paid = paidAd($this->adminHeaders, $this->category, 1, 'كامري مدفوعة', '2026-11-02 10:00:00');

    $pinned = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'كامري مثبتة']]);
    $pinned->forceFill(['is_pinned' => true, 'published_at' => '2026-10-01 10:00:00'])->save();

    $ids = pageIds(['q' => 'كامري']);

    expect($ids)->toBe([$freeNewer->getKey(), $paid->getKey(), $pinned->getKey()])
        ->and($ids[0])->not->toBe($pinned->getKey());
});

it('keeps the category page to the category and the pages it contains', function () {
    $parent = searchCategory('search-cars-parent');
    $child = Category::create([
        'name' => ['ar' => 'سيارات مستعملة', 'en' => 'Used cars'],
        'slug' => 'search-used-cars',
        'parent_id' => $parent->getKey(),
    ]);

    $other = searchCategory('search-bikes');

    $inParent = liveSearchAd($this->adminHeaders, $parent);
    liveSearchAd($this->adminHeaders, $other);

    expect(pageIds(['category_id' => $parent->getKey()]))->toBe([$inParent->getKey()])
        ->and($child->getKey())->not->toBe($parent->getKey());
});
