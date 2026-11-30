<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;

/*
|--------------------------------------------------------------------------
| E2-05: subcategories reuse their parent's fields
|--------------------------------------------------------------------------
|
| The subcategory does not copy the parent's fields; it reads them. A change
| the Admin makes on the parent is therefore already true for every
| subcategory, with no second write and no way for the two to drift.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('content.manage');

    $this->token = auth('api')->login($this->admin);

    $this->main = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $this->sub = Category::create([
        'name' => ['ar' => 'تويوتا'], 'slug' => 'toyota', 'parent_id' => $this->main->id,
    ]);
});

function addField(string $token, int $categoryId, array $payload): array
{
    return test()->withHeaders(asAdmin($token))
        ->postJson("/api/v1/admin/categories/{$categoryId}/fields", $payload)
        ->assertCreated()
        ->json('data');
}

function formKeys(int $categoryId): array
{
    return collect(test()->getJson("/api/v1/categories/{$categoryId}/form")->assertOk()->json('data.fields'))
        ->pluck('key')->all();
}

function formField(int $categoryId, string $key): ?array
{
    return collect(test()->getJson("/api/v1/categories/{$categoryId}/form")->json('data.fields'))
        ->firstWhere('key', $key);
}

it('carries a parent field change into its subcategories', function () {
    $field = addField($this->token, $this->main->id, [
        'field_type' => 'short_text',
        'key' => 'model',
        'label' => ['ar' => 'الموديل'],
    ]);

    expect(formField($this->sub->id, 'model'))->not->toBeNull()
        ->and(formField($this->sub->id, 'model')['is_required'])->toBeFalse();

    $this->withHeaders(asAdmin($this->token))
        ->patchJson("/api/v1/admin/category-fields/{$field['id']}", [
            'label' => ['ar' => 'الموديل بالتفصيل', 'en' => 'Model details'],
            'is_required' => true,
            'is_filterable' => true,
        ])->assertOk();

    $onSub = formField($this->sub->id, 'model');

    expect($onSub['id'])->toBe($field['id'])
        ->and($onSub['label']['ar'])->toBe('الموديل بالتفصيل')
        ->and($onSub['is_required'])->toBeTrue()
        ->and($onSub['is_filterable'])->toBeTrue();
});

it('shows a parent field added after the subcategory was created', function () {
    addField($this->token, $this->sub->id, [
        'field_type' => 'number', 'key' => 'year', 'label' => ['ar' => 'سنة الصنع'],
    ]);

    addField($this->token, $this->main->id, [
        'field_type' => 'short_text', 'key' => 'model', 'label' => ['ar' => 'الموديل'],
    ]);

    expect(formKeys($this->sub->id))->toBe(['model', 'year']);
});

it('drops a hidden parent field from its subcategories', function () {
    $field = addField($this->token, $this->main->id, [
        'field_type' => 'color', 'key' => 'paint', 'label' => ['ar' => 'اللون'],
    ]);

    expect(formKeys($this->sub->id))->toContain('paint');

    $this->withHeaders(asAdmin($this->token))
        ->deleteJson("/api/v1/admin/category-fields/{$field['id']}")
        ->assertOk();

    expect(formKeys($this->sub->id))->not->toContain('paint')
        ->and(formKeys($this->main->id))->not->toContain('paint');
});

it('keeps a subcategory field inside the subcategory', function () {
    addField($this->token, $this->sub->id, [
        'field_type' => 'short_text', 'key' => 'trim', 'label' => ['ar' => 'الفئة'],
    ]);

    expect(formKeys($this->sub->id))->toContain('trim')
        ->and(formKeys($this->main->id))->not->toContain('trim');
});

it('asks an inherited key once even when the subcategory reuses it', function () {
    addField($this->token, $this->main->id, [
        'field_type' => 'short_text', 'key' => 'model', 'label' => ['ar' => 'الموديل'],
    ]);
    addField($this->token, $this->sub->id, [
        'field_type' => 'short_text', 'key' => 'model', 'label' => ['ar' => 'الموديل'],
    ]);

    expect(formKeys($this->sub->id))->toBe(['model'])
        ->and($this->sub->fields()->where('key', 'model')->count())->toBe(1)
        ->and($this->main->fields()->where('key', 'model')->count())->toBe(1);
});
