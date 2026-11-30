<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E7-02: keyword search
|--------------------------------------------------------------------------
|
| A word finds an ad by its title, its description or an answer, in either
| language, whatever spelling the visitor typed, and the best match comes
| first.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

function foundIds(array $query = []): array
{
    $response = withAuth([])->getJson('/api/v1/search?'.http_build_query($query));

    $response->assertOk();

    return collect($response->json('data'))->pluck('id')->all();
}

it('matches the title, the description and the field values, in both languages', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category, ['model' => 'كورولا'], [
        'title' => ['ar' => 'تويوتا كورولا 2020', 'en' => 'Toyota Corolla 2020'],
        'description' => ['ar' => 'سيارة بحالة ممتازة', 'en' => 'A car in great shape'],
    ]);

    expect(foundIds(['q' => 'تويوتا']))->toBe([$ad->getKey()])
        ->and(foundIds(['q' => 'Toyota']))->toBe([$ad->getKey()])
        ->and(foundIds(['q' => 'ممتازة']))->toBe([$ad->getKey()])
        ->and(foundIds(['q' => 'shape']))->toBe([$ad->getKey()])
        // The answer to a field is searchable too.
        ->and(foundIds(['q' => 'كورولا']))->toBe([$ad->getKey()]);
});

it('reads the same letter however the visitor spells it', function () {
    $ahmed = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'أحمد للسيارات']]);
    $school = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'مدرسة تعليم القيادة']]);
    $ali = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'علي محمد']]);

    expect(foundIds(['q' => 'احمد']))->toBe([$ahmed->getKey()])
        ->and(foundIds(['q' => 'أحمد']))->toBe([$ahmed->getKey()])
        ->and(foundIds(['q' => 'مدرسه']))->toBe([$school->getKey()])
        ->and(foundIds(['q' => 'مدرسة']))->toBe([$school->getKey()])
        ->and(foundIds(['q' => 'على']))->toBe([$ali->getKey()])
        ->and(foundIds(['q' => 'علي']))->toBe([$ali->getKey()]);
});

it('ignores the diacritics a visitor may or may not type', function () {
    $ad = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'مُحَمَّد للعقارات']]);

    expect(foundIds(['q' => 'محمد']))->toBe([$ad->getKey()])
        ->and(foundIds(['q' => 'مُحَمَّد']))->toBe([$ad->getKey()]);
});

it('puts the ad whose title holds the word above one that only mentions it', function () {
    $inTitle = liveSearchAd($this->adminHeaders, $this->category, [], [
        'title' => ['ar' => 'كامري 2021'],
        'description' => ['ar' => 'حالة جيدة'],
    ]);

    $inDescription = liveSearchAd($this->adminHeaders, $this->category, [], [
        'title' => ['ar' => 'سيارة عائلية'],
        'description' => ['ar' => 'بديلة عن كامري'],
    ]);

    expect(foundIds(['q' => 'كامري']))->toBe([$inTitle->getKey(), $inDescription->getKey()]);
});

it('never returns an ad that is not live', function () {
    $pending = submitAd(authHeaders(User::factory()->create()), $this->category, [
        'title' => ['ar' => 'كامري للبيع'],
    ]);

    $live = liveSearchAd($this->adminHeaders, $this->category, [], ['title' => ['ar' => 'كامري جديدة']]);

    expect(foundIds(['q' => 'كامري']))->toBe([$live->getKey()])
        ->and($pending->status->value)->toBe('pending');
});
