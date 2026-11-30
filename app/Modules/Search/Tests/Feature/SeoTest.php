<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-08: SEO basics
|--------------------------------------------------------------------------
|
| A search engine gets a list of the addresses worth crawling - live ads and
| visible categories, nothing paused or expired - and each page carries a
| title and a description. Contact details never leave the platform.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

it('lists the live ads and the categories in the sitemap', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category);

    $sitemap = withAuth([])->getJson('/api/v1/sitemap');

    $sitemap->assertOk();

    $urls = collect($sitemap->json('data'))->pluck('url')->all();

    expect($urls)->toContain('/ads/'.$ad->address())
        ->and($urls)->toContain('/categories/'.$this->category->slug);
});

it('leaves a paused, expired or suspended ad out of the sitemap', function () {
    $live = liveSearchAd($this->adminHeaders, $this->category);

    $paused = liveSearchAd($this->adminHeaders, $this->category);
    withAuth(authHeaders($paused->user))->postJson("/api/v1/my/ads/{$paused->getKey()}/pause")->assertOk();

    $suspended = liveSearchAd($this->adminHeaders, $this->category);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$suspended->getKey()}/suspend", ['reason' => 'مخالف'])->assertOk();

    $expired = liveSearchAd($this->adminHeaders, $this->category);
    $expired->forceFill(['expires_at' => now()->subDay()])->save();

    $urls = collect(withAuth([])->getJson('/api/v1/sitemap')->json('data'))->pluck('url')->all();

    expect($urls)->toContain('/ads/'.$live->address())
        ->and($urls)->not->toContain('/ads/'.$paused->address())
        ->and($urls)->not->toContain('/ads/'.$suspended->address())
        ->and($urls)->not->toContain('/ads/'.$expired->address());
});

it('keeps the contact details out of the sitemap', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category);

    $response = withAuth([])->getJson('/api/v1/sitemap');

    expect($response->getContent())->not->toContain('+201000000003')
        ->and($ad->whatsapp_number)->toBe('+201000000003');
});

it('gives the ad page a title and a description for search engines', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category, [], [
        'title' => ['ar' => 'تويوتا كورولا', 'en' => 'Toyota Corolla'],
    ]);

    $page = withAuth([])->getJson('/api/v1/ads/'.$ad->address());

    $page->assertOk();

    expect($page->json('data.meta.title.ar'))->toBe('تويوتا كورولا')
        ->and($page->json('data.meta.description.ar'))->toContain('تويوتا كورولا')
        ->and($page->json('data.meta.description.en'))->toContain('Toyota Corolla');
});

it('gives the category a title and a description for search engines', function () {
    $categories = withAuth([])->getJson('/api/v1/categories');

    $categories->assertOk();

    expect($categories->json('data.0.meta.title.ar'))->toBe('سيارات')
        ->and($categories->json('data.0.meta.description.ar'))->toContain('سيارات');
});
