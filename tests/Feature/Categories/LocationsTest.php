<?php

use App\Models\Location;
use App\Models\User;
use Database\Seeders\FieldTypesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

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

it('refuses a third level', function () {
    $governorate = Location::create(['name' => ['ar' => 'الجيزة'], 'slug' => 'giza']);
    $area = Location::create(['name' => ['ar' => 'الدقي'], 'slug' => 'dokki', 'parent_id' => $governorate->id]);

    $this->withHeaders(adminHeaders($this->token))
        ->postJson('/api/v1/admin/locations', [
            'parent_id' => $area->id,
            'name' => ['ar' => 'شارع'], 'slug' => 'street',
        ])->assertStatus(422);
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
