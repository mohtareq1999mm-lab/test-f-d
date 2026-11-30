<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Models\User;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('content.manage');
    $this->token = auth('api')->login($this->admin);
});

function adminHeaders(string $token): array
{
    return ['Authorization' => "Bearer {$token}"];
}

it('builds a governorate and its areas', function () {
    $governorate = $this->withHeaders(adminHeaders($this->token))
        ->postJson('/api/v1/admin/locations', [
            'name' => ['ar' => 'الجيزة', 'en' => 'Giza'],
            'slug' => 'giza',
        ])->assertCreated()->json('data.id');

    $this->withHeaders(adminHeaders($this->token))
        ->postJson('/api/v1/admin/locations', [
            'parent_id' => $governorate,
            'name' => ['ar' => 'الدقي', 'en' => 'Dokki'],
            'slug' => 'dokki',
        ])->assertCreated();

    $tree = $this->getJson('/api/v1/locations')->assertOk()->json('data');

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['children'])->toHaveCount(1)
        ->and($tree[0]['children'][0]['name']['ar'])->toBe('الدقي');
});

it('builds a location tree as deep as the admin wants', function () {
    $governorate = $this->withHeaders(adminHeaders($this->token))
        ->postJson('/api/v1/admin/locations', ['name' => ['ar' => 'الجيزة'], 'slug' => 'giza'])
        ->assertCreated()->json('data.id');

    $area = $this->withHeaders(adminHeaders($this->token))
        ->postJson('/api/v1/admin/locations', [
            'parent_id' => $governorate, 'name' => ['ar' => 'الدقي'], 'slug' => 'dokki',
        ])->assertCreated()->json('data.id');

    $street = $this->withHeaders(adminHeaders($this->token))
        ->postJson('/api/v1/admin/locations', [
            'parent_id' => $area, 'name' => ['ar' => 'شارع التحرير'], 'slug' => 'tahrir',
        ])->assertCreated()->json('data.id');

    $this->withHeaders(adminHeaders($this->token))
        ->postJson('/api/v1/admin/locations', [
            'parent_id' => $street, 'name' => ['ar' => 'عمارة ٥'], 'slug' => 'building-5',
        ])->assertCreated();

    $tree = $this->getJson('/api/v1/locations')->assertOk()->json('data');

    expect($tree[0]['children'][0]['children'][0]['children'][0]['name']['ar'])->toBe('عمارة ٥');
});

it('moves a location and refuses a move inside itself', function () {
    $giza = Location::create(['name' => ['ar' => 'الجيزة'], 'slug' => 'giza']);
    $dokki = Location::create(['name' => ['ar' => 'الدقي'], 'slug' => 'dokki', 'parent_id' => $giza->id]);
    $street = Location::create(['name' => ['ar' => 'شارع'], 'slug' => 'street', 'parent_id' => $dokki->id]);
    $cairo = Location::create(['name' => ['ar' => 'القاهرة'], 'slug' => 'cairo']);

    $this->withHeaders(adminHeaders($this->token))
        ->patchJson("/api/v1/admin/locations/{$dokki->id}", ['parent_id' => $cairo->id])
        ->assertOk()->assertJsonPath('data.parent_id', $cairo->id);

    expect($dokki->refresh()->parent_id)->toBe($cairo->id)
        ->and($street->refresh()->parent_id)->toBe($dokki->id);

    $alex = Location::create(['name' => ['ar' => 'الإسكندرية'], 'slug' => 'alex']);
    $sidi = Location::create(['name' => ['ar' => 'سيدي جابر'], 'slug' => 'sidi-gaber', 'parent_id' => $alex->id]);
    $block = Location::create(['name' => ['ar' => 'بلوك ٣'], 'slug' => 'block-3', 'parent_id' => $sidi->id]);

    $this->withHeaders(adminHeaders($this->token))
        ->patchJson("/api/v1/admin/locations/{$alex->id}", ['parent_id' => $block->id])
        ->assertStatus(422);

    expect($alex->refresh()->parent_id)->toBeNull()
        ->and($block->refresh()->parent_id)->toBe($sidi->id);
});

it('stores the area an account picked', function () {
    $governorate = Location::create(['name' => ['ar' => 'الجيزة'], 'slug' => 'giza']);
    $area = Location::create(['name' => ['ar' => 'الدقي'], 'slug' => 'dokki', 'parent_id' => $governorate->id]);

    $user = User::factory()->create(['mobile' => '+201000000001']);
    $token = auth('api')->login($user);

    $this->withHeaders(adminHeaders($token))
        ->patchJson('/api/v1/me/profile', [
            'mobile' => '+201000000001',
            'area' => 'الدقي',
            'location_id' => $area->id,
        ])->assertOk()->assertJsonPath('data.location_id', $area->id);

    expect($user->refresh()->location_id)->toBe($area->id);
});

it('refuses a governorate as the account area', function () {
    $governorate = Location::create(['name' => ['ar' => 'الجيزة'], 'slug' => 'giza']);

    $user = User::factory()->create(['mobile' => '+201000000002']);
    $token = auth('api')->login($user);

    $this->withHeaders(adminHeaders($token))
        ->patchJson('/api/v1/me/profile', [
            'mobile' => '+201000000002',
            'area' => 'الجيزة',
            'location_id' => $governorate->id,
        ])->assertStatus(422);
});

it('hides a location from the picker and refuses deleting one with areas', function () {
    $governorate = Location::create(['name' => ['ar' => 'الجيزة'], 'slug' => 'giza']);
    Location::create(['name' => ['ar' => 'الدقي'], 'slug' => 'dokki', 'parent_id' => $governorate->id]);

    $this->withHeaders(adminHeaders($this->token))
        ->deleteJson("/api/v1/admin/locations/{$governorate->id}")
        ->assertStatus(422);

    $this->withHeaders(adminHeaders($this->token))
        ->patchJson("/api/v1/admin/locations/{$governorate->id}", ['is_hidden' => true])
        ->assertOk();

    $this->getJson('/api/v1/locations')->assertOk()->assertJsonCount(0, 'data');
});
