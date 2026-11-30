<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;

/*
| The advertiser form asks the API for the limits a new ad is checked against,
| so it can refuse a file before uploading it.
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);
});

it('returns the platform media limits for a signed in advertiser', function () {
    $user = User::factory()->create();
    $category = adCategory();

    withAuth(authHeaders($user))
        ->getJson('/api/v1/my/media-limits?category_id='.$category->getKey())
        ->assertOk()
        ->assertJsonPath('data.max_images', 10)
        ->assertJsonPath('data.max_image_kb', 5120)
        ->assertJsonPath('data.max_video_files', 1)
        ->assertJsonPath('data.max_video_kb', 51200);
});

it('needs a category and a signed in user', function () {
    $user = User::factory()->create();

    withAuth(authHeaders($user))->getJson('/api/v1/my/media-limits')->assertStatus(422);

    forgetGuards();
    test()->flushHeaders();

    $this->getJson('/api/v1/my/media-limits?category_id=1', ['Accept' => 'application/json'])->assertStatus(401);
});
