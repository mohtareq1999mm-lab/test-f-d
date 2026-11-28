<?php

use App\Models\Category;
use App\Models\CategoryField;
use App\Models\User;
use App\Support\Categories\AdUsage;
use Database\Seeders\FieldTypesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('content.manage');

    $this->token = auth('api')->login($this->admin);
});

function asAdmin(string $token): array
{
    return ['Authorization' => "Bearer {$token}"];
}

it('creates a main category with its image field', function () {
    $response = $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', [
            'name' => ['ar' => 'سيارات', 'en' => 'Cars'],
            'slug' => 'cars',
        ])->assertCreated();

    $category = Category::firstWhere('slug', 'cars');

    expect($response->json('data.name.ar'))->toBe('سيارات')
        ->and($category->fields()->count())->toBe(1)
        ->and($category->fields()->first()->fieldType->key)->toBe('images');
});

it('refuses a third level', function () {
    $main = Category::create(['name' => ['ar' => 'عقارات'], 'slug' => 'property']);
    $sub = Category::create(['name' => ['ar' => 'شقق'], 'slug' => 'apartments', 'parent_id' => $main->id]);

    $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', [
            'parent_id' => $sub->id,
            'name' => ['ar' => 'غرف'],
            'slug' => 'rooms',
        ])->assertStatus(422);
});

it('reorders only inside one level', function () {
    $first = Category::create(['name' => ['ar' => 'أ'], 'slug' => 'a', 'position' => 1]);
    $second = Category::create(['name' => ['ar' => 'ب'], 'slug' => 'b', 'position' => 2]);

    $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories/reorder', ['ids' => [$second->id, $first->id]])
        ->assertOk();

    expect($second->refresh()->position)->toBe(1)
        ->and($first->refresh()->position)->toBe(2);
});

it('hides a category from the public tree', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);

    $this->withHeaders(asAdmin($this->token))
        ->patchJson("/api/v1/admin/categories/{$category->id}", ['is_hidden' => true])
        ->assertOk();

    $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(0, 'data');
});

it('hides instead of deleting a category that has ads', function () {
    $this->app->bind(AdUsage::class, fn () => new class implements AdUsage
    {
        public function countForCategory(int $categoryId): int
        {
            return 3;
        }
    });

    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);

    $this->withHeaders(asAdmin($this->token))
        ->deleteJson("/api/v1/admin/categories/{$category->id}")
        ->assertStatus(422);

    expect(Category::find($category->id))->not->toBeNull();
});

it('deletes an empty category', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);

    $this->withHeaders(asAdmin($this->token))
        ->deleteJson("/api/v1/admin/categories/{$category->id}")
        ->assertOk();

    expect(Category::find($category->id))->toBeNull();
});

it('lists the field types the admin can attach', function () {
    $response = $this->withHeaders(asAdmin($this->token))
        ->getJson('/api/v1/admin/field-types')->assertOk();

    $keys = collect($response->json('data'))->pluck('key');

    expect($keys)->toContain('short_text', 'single_choice', 'date_range', 'color', 'images', 'video');
});

it('uses the same type with different labels in two categories', function () {
    $cars = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $property = Category::create(['name' => ['ar' => 'عقارات'], 'slug' => 'property']);

    foreach ([[$cars, 'سنة الصنع'], [$property, 'سنة البناء']] as [$category, $label]) {
        $this->withHeaders(asAdmin($this->token))
            ->postJson("/api/v1/admin/categories/{$category->id}/fields", [
                'field_type' => 'number',
                'key' => 'year',
                'label' => ['ar' => $label, 'en' => 'Year'],
                'is_filterable' => true,
            ])->assertCreated();
    }

    expect($cars->fields()->where('key', 'year')->first()->label['ar'])->toBe('سنة الصنع')
        ->and($property->fields()->where('key', 'year')->first()->label['ar'])->toBe('سنة البناء');
});

it('shows the parent fields before the subcategory fields', function () {
    $main = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);
    $sub = Category::create(['name' => ['ar' => 'تويوتا'], 'slug' => 'toyota', 'parent_id' => $main->id]);

    $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$main->id}/fields", [
            'field_type' => 'short_text', 'key' => 'model', 'label' => ['ar' => 'الموديل'],
        ])->assertCreated();

    $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$sub->id}/fields", [
            'field_type' => 'number', 'key' => 'year', 'label' => ['ar' => 'سنة الصنع'],
        ])->assertCreated();

    $keys = collect($this->getJson("/api/v1/categories/{$sub->id}/form")->assertOk()->json('data.fields'))
        ->pluck('key')->all();

    expect($keys)->toBe(['model', 'year']);
});

it('hides a removed field without deleting it', function () {
    $category = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars']);

    $field = $this->withHeaders(asAdmin($this->token))
        ->postJson("/api/v1/admin/categories/{$category->id}/fields", [
            'field_type' => 'short_text', 'key' => 'color_name', 'label' => ['ar' => 'اللون'],
        ])->assertCreated()->json('data');

    $this->withHeaders(asAdmin($this->token))
        ->deleteJson("/api/v1/admin/category-fields/{$field['id']}")
        ->assertOk();

    expect(CategoryField::find($field['id']))->not->toBeNull()
        ->and(CategoryField::find($field['id'])->is_hidden)->toBeTrue();

    $keys = collect($this->getJson("/api/v1/categories/{$category->id}/form")->json('data.fields'))->pluck('key');

    expect($keys)->not->toContain('color_name');
});

it('keeps at least one visible image field per category', function () {
    $id = $this->withHeaders(asAdmin($this->token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'سيارات'], 'slug' => 'cars'])
        ->assertCreated()->json('data.id');

    $images = Category::find($id)->fields()->first();

    $this->withHeaders(asAdmin($this->token))
        ->deleteJson("/api/v1/admin/category-fields/{$images->id}")
        ->assertStatus(422);
});

it('refuses category management without the permission', function () {
    $user = User::factory()->create();
    $token = auth('api')->login($user);

    $this->withHeaders(asAdmin($token))
        ->postJson('/api/v1/admin/categories', ['name' => ['ar' => 'سيارات'], 'slug' => 'cars'])
        ->assertForbidden();
});
