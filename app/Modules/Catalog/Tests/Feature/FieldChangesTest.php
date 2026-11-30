<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryField;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;

/*
|--------------------------------------------------------------------------
| E2-06: changing a category's fields never breaks its ads
|--------------------------------------------------------------------------
|
| A field is a row that ads answer against. Renaming it keeps the row, and
| removing it only hides it, so no saved answer is orphaned. An ad that was
| published stays published; the next edit of an ad is where a new required
| field is asked for, and that belongs to the ad form of Epic 3.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('content.manage');

    $this->token = auth('api')->login($this->admin);

    $this->category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
});

function createChoiceField(string $token, int $categoryId, string $key = 'fuel'): array
{
    return test()->withHeaders(asAdmin($token))
        ->postJson("/api/v1/admin/categories/{$categoryId}/fields", [
            'field_type' => 'single_choice',
            'key' => $key,
            'label' => ['ar' => 'الوقود'],
            'options' => [
                ['value' => 'petrol', 'name' => ['ar' => 'بنزين']],
                ['value' => 'diesel', 'name' => ['ar' => 'سولار']],
            ],
        ])->assertCreated()->json('data');
}

it('keeps the saved options when a field is renamed', function () {
    $field = createChoiceField($this->token, $this->category->id);

    $this->withHeaders(asAdmin($this->token))
        ->patchJson("/api/v1/admin/category-fields/{$field['id']}", [
            'label' => ['ar' => 'نوع الوقود', 'en' => 'Fuel type'],
        ])->assertOk();

    $saved = CategoryField::find($field['id']);

    expect($saved->label['ar'])->toBe('نوع الوقود')
        ->and($saved->key)->toBe('fuel')
        ->and($saved->options()->pluck('value')->all())->toBe(['petrol', 'diesel']);
});

it('hides a removed field and keeps its options', function () {
    $field = createChoiceField($this->token, $this->category->id);

    $this->withHeaders(asAdmin($this->token))
        ->deleteJson("/api/v1/admin/category-fields/{$field['id']}")
        ->assertOk();

    $saved = CategoryField::find($field['id']);

    expect($saved)->not->toBeNull()
        ->and($saved->is_hidden)->toBeTrue()
        ->and($saved->hidden_at)->not->toBeNull()
        ->and($saved->options()->count())->toBe(2);
});

it('brings a removed field back on the same row', function () {
    $field = createChoiceField($this->token, $this->category->id);

    $this->withHeaders(asAdmin($this->token))
        ->deleteJson("/api/v1/admin/category-fields/{$field['id']}")
        ->assertOk();

    $restored = $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$this->category->id}/fields", [
            'field_type' => 'single_choice',
            'key' => 'fuel',
            'label' => ['ar' => 'الوقود تاني'],
            'options' => [
                ['value' => 'petrol', 'name' => ['ar' => 'بنزين']],
            ],
        ])->assertCreated()->json('data');

    expect($restored['id'])->toBe($field['id'])
        ->and($restored['is_hidden'])->toBeFalse()
        ->and($restored['label']['ar'])->toBe('الوقود تاني')
        ->and(CategoryField::query()->where('category_id', $this->category->id)->where('key', 'fuel')->count())->toBe(1);
});

it('refuses a key that a visible field already uses', function () {
    createChoiceField($this->token, $this->category->id);

    $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$this->category->id}/fields", [
            'field_type' => 'short_text',
            'key' => 'fuel',
            'label' => ['ar' => 'حقل تاني'],
        ])->assertStatus(422);
});

it('keeps a field that other categories do not use untouched', function () {
    $other = Category::create(['name' => ['ar' => 'عقارات'], 'slug' => 'property']);

    $field = createChoiceField($this->token, $this->category->id);

    $this->withHeaders(asAdmin($this->token))
        ->patchJson("/api/v1/admin/category-fields/{$field['id']}", [
            'label' => ['ar' => 'وقود مختلف'],
        ])->assertOk();

    expect($other->fields()->where('key', 'fuel')->exists())->toBeFalse()
        ->and(CategoryField::query()->where('key', 'fuel')->count())->toBe(1);
});
