<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Placement\Models\HomeSection;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-03: the home page the Admin builds
|--------------------------------------------------------------------------
|
| The home page is a list of sections the Admin adds, hides and reorders. Each
| section has a type, text in both languages and a period it shows in, and a
| change shows without a new release.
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
});

function createSection(array $headers, array $payload): array
{
    $response = withAuth($headers)->postJson('/api/v1/admin/home-sections', $payload);

    $response->assertCreated();

    return $response->json('data');
}

it('builds the home page from sections of the four types, in the Admin order', function () {
    createSection($this->placementHeaders, [
        'type' => 'text_block',
        'title' => ['ar' => 'أهلاً', 'en' => 'Welcome'],
        'body' => ['ar' => 'نص ترحيبي', 'en' => 'A welcome text'],
    ]);

    createSection($this->placementHeaders, [
        'type' => 'banner',
        'title' => ['ar' => 'بانر', 'en' => 'Banner'],
        'settings' => ['link' => '/packages'],
    ]);

    createSection($this->placementHeaders, [
        'type' => 'categories',
        'title' => ['ar' => 'الفئات', 'en' => 'Categories'],
    ]);

    createSection($this->placementHeaders, [
        'type' => 'ads_slider',
        'title' => ['ar' => 'إعلانات مميزة', 'en' => 'Featured ads'],
    ]);

    $home = withAuth([])->getJson('/api/v1/home');

    $home->assertOk();

    expect(collect($home->json('data'))->pluck('type')->all())
        ->toBe(['text_block', 'banner', 'categories', 'ads_slider'])
        ->and($home->json('data.0.title'))->toBe(['ar' => 'أهلاً', 'en' => 'Welcome'])
        ->and($home->json('data.0.body.ar'))->toBe('نص ترحيبي')
        ->and($home->json('data.1.link'))->toBe('/packages')
        ->and($home->json('data.2.categories.0.slug'))->toBe($this->category->slug)
        ->and($home->json('data.3.ads'))->toBe([]);
});

it('hides a section the Admin turned off', function () {
    $visible = createSection($this->placementHeaders, [
        'type' => 'text_block',
        'title' => ['ar' => 'ظاهر'],
    ]);

    $hidden = createSection($this->placementHeaders, [
        'type' => 'text_block',
        'title' => ['ar' => 'مخفي'],
        'is_visible' => false,
    ]);

    $types = collect(withAuth([])->getJson('/api/v1/home')->json('data'))->pluck('id')->all();

    expect($types)->toBe([$visible['id']])
        ->and($hidden['is_visible'])->toBeFalse();
});

it('shows a section only inside the period the Admin set', function () {
    createSection($this->placementHeaders, [
        'type' => 'text_block',
        'title' => ['ar' => 'عرض الأسبوع'],
        'visible_from' => '2026-12-01 00:00:00',
        'visible_until' => '2026-12-07 23:59:59',
    ]);

    $this->travelTo('2026-11-30 12:00:00');
    expect(withAuth([])->getJson('/api/v1/home')->json('data'))->toBe([]);

    $this->travelTo('2026-12-03 12:00:00');
    expect(withAuth([])->getJson('/api/v1/home')->json('data'))->toHaveCount(1);

    $this->travelTo('2026-12-08 12:00:00');
    expect(withAuth([])->getJson('/api/v1/home')->json('data'))->toBe([]);
});

it('reorders the sections', function () {
    $first = createSection($this->placementHeaders, ['type' => 'text_block', 'title' => ['ar' => 'أول']]);
    $second = createSection($this->placementHeaders, ['type' => 'text_block', 'title' => ['ar' => 'تاني']]);

    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-sections/reorder', [
        'ids' => [$second['id'], $first['id']],
    ])->assertOk();

    expect(collect(withAuth([])->getJson('/api/v1/home')->json('data'))->pluck('id')->all())
        ->toBe([$second['id'], $first['id']]);

    $this->assertDatabaseHas('audit_logs', ['action' => 'home.sections_reordered']);
});

it('refuses a section type the platform does not have', function () {
    withAuth($this->placementHeaders)->postJson('/api/v1/admin/home-sections', [
        'type' => 'video_wall',
        'title' => ['ar' => 'فيديو'],
    ])->assertStatus(422)->assertJsonValidationErrors('type');
});

it('requires the placement permission to change the home page', function () {
    withAuth($this->adminHeaders)->postJson('/api/v1/admin/home-sections', [
        'type' => 'text_block',
        'title' => ['ar' => 'نص'],
    ])->assertForbidden();

    expect(HomeSection::query()->count())->toBe(0);
});

it('hides, shows and deletes an existing section by id', function () {
    $section = createSection($this->placementHeaders, [
        'type' => 'text_block',
        'title' => ['ar' => 'أهلاً', 'en' => 'Welcome'],
        'body' => ['ar' => 'نص', 'en' => 'Text'],
    ]);

    withAuth($this->placementHeaders)->patchJson('/api/v1/admin/home-sections/'.$section['id'], ['is_visible' => false])
        ->assertOk()
        ->assertJsonPath('data.id', $section['id'])
        ->assertJsonPath('data.is_visible', false);

    expect(HomeSection::query()->count())->toBe(1);

    withAuth($this->placementHeaders)->deleteJson('/api/v1/admin/home-sections/'.$section['id'])->assertSuccessful();

    expect(HomeSection::query()->count())->toBe(0);
});
