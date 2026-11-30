<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E7-03: filters
|--------------------------------------------------------------------------
|
| The filter panel comes from the category's own fields, each field type
| filters the way its values are shaped, filters combine, and an ad that never
| answered a field does not match a filter on it.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);

    $this->fields = $this->category->fields()->get()->keyBy('key');
});

function filteredIds(array $query): array
{
    $response = withAuth([])->getJson('/api/v1/search?'.http_build_query($query));

    $response->assertOk();

    return collect($response->json('data'))->pluck('id')->sort()->values()->all();
}

function idsOf(array $ads): array
{
    return collect($ads)->map->getKey()->sort()->values()->all();
}

it('lists the filters the category declares, with their choices', function () {
    $response = withAuth([])->getJson('/api/v1/search/filters?category_id='.$this->category->getKey());

    $response->assertOk();

    $fields = collect($response->json('data.fields'))->keyBy('key');

    expect($fields->keys()->sort()->values()->all())->toBe(['gear', 'negotiable', 'price', 'year'])
        ->and($fields['price']['type'])->toBe('number')
        ->and($fields['gear']['type'])->toBe('single_choice')
        ->and($fields['negotiable']['type'])->toBe('yes_no')
        ->and(collect($fields['gear']['options'])->pluck('value')->all())->toBe(['automatic', 'manual'])
        ->and($fields['gear']['options'][0]['name']['ar'])->toBe('أوتوماتيك')
        // A field the Admin did not mark as filterable is not offered.
        ->and($fields->has('model'))->toBeFalse()
        ->and($response->json('data.sorts'))->toContain('newest', 'price_asc', 'top');
});

it('filters a number field by range', function () {
    $cheap = liveSearchAd($this->adminHeaders, $this->category, ['price' => 100000]);
    $middle = liveSearchAd($this->adminHeaders, $this->category, ['price' => 300000]);
    $dear = liveSearchAd($this->adminHeaders, $this->category, ['price' => 900000]);

    $price = $this->fields['price']->getKey();

    expect(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$price => ['min' => 200000, 'max' => 500000]]]))
        ->toBe([$middle->getKey()])
        ->and(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$price => ['min' => 200000]]]))
        ->toBe(idsOf([$middle, $dear]))
        ->and(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$price => ['max' => 100000]]]))
        ->toBe([$cheap->getKey()]);
});

it('filters a choice field by its option', function () {
    $automatic = liveSearchAd($this->adminHeaders, $this->category, ['gear' => 'automatic']);
    $manual = liveSearchAd($this->adminHeaders, $this->category, ['gear' => 'manual']);

    $gear = $this->fields['gear']->getKey();

    expect(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$gear => 'automatic']]))
        ->toBe([$automatic->getKey()])
        ->and(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$gear => 'manual']]))
        ->toBe([$manual->getKey()]);
});

it('filters a yes or no field by its value', function () {
    $yes = liveSearchAd($this->adminHeaders, $this->category, ['negotiable' => true]);
    $no = liveSearchAd($this->adminHeaders, $this->category, ['negotiable' => false]);

    $negotiable = $this->fields['negotiable']->getKey();

    expect(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$negotiable => true]]))
        ->toBe([$yes->getKey()])
        ->and(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$negotiable => false]]))
        ->toBe([$no->getKey()]);
});

it('combines filters', function () {
    $match = liveSearchAd($this->adminHeaders, $this->category, ['gear' => 'automatic', 'price' => 300000]);
    liveSearchAd($this->adminHeaders, $this->category, ['gear' => 'manual', 'price' => 300000]);
    liveSearchAd($this->adminHeaders, $this->category, ['gear' => 'automatic', 'price' => 900000]);

    $query = [
        'category_id' => $this->category->getKey(),
        'filters' => [
            $this->fields['gear']->getKey() => 'automatic',
            $this->fields['price']->getKey() => ['min' => 200000, 'max' => 500000],
        ],
    ];

    expect(filteredIds($query))->toBe([$match->getKey()]);
});

it('does not match an ad that never answered the field', function () {
    // An ad added before the Admin created the gear field has no answer for it.
    $withoutGear = liveSearchAd($this->adminHeaders, $this->category, ['price' => 300000]);
    $withGear = liveSearchAd($this->adminHeaders, $this->category, ['gear' => 'automatic', 'price' => 300000]);

    expect(filteredIds(['category_id' => $this->category->getKey(), 'filters' => [$this->fields['gear']->getKey() => 'automatic']]))
        ->toBe([$withGear->getKey()])
        ->and($withoutGear->getKey())->not->toBe($withGear->getKey());
});

it('narrows by category and by location', function () {
    $other = searchCategory('search-bikes');

    $inCategory = liveSearchAd($this->adminHeaders, $this->category);
    liveSearchAd($this->adminHeaders, $other);

    expect(filteredIds(['category_id' => $this->category->getKey()]))->toBe([$inCategory->getKey()]);
});

it('refuses a filter on a field the category does not offer', function () {
    liveSearchAd($this->adminHeaders, $this->category);

    withAuth([])->getJson('/api/v1/search?category_id='.$this->category->getKey().'&filters[99999]=x')
        ->assertStatus(422)
        ->assertJsonValidationErrors('filters');

    withAuth([])->getJson('/api/v1/search?filters[1]=x')
        ->assertStatus(422)
        ->assertJsonValidationErrors('filters');
});
