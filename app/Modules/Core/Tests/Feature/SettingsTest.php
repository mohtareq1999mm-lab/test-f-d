<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SettingService;

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class]);
});

function settingsAdmin(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo('settings.manage');

    return $user;
}

it('changes behaviour without a new release', function () {
    $admin = settingsAdmin();
    $token = auth('api')->login($admin);

    expect(app(SettingService::class)->get('content.media_max_images'))->toBe(10);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson('/api/v1/admin/settings/content.media_max_images', ['value' => 3])
        ->assertOk()
        ->assertJsonPath('data.value', 3);

    // The code that reads the limit sees the new value straight away.
    expect(app(SettingService::class)->get('content.media_max_images'))->toBe(3);
});

it('audits every change with the old and the new value', function () {
    $admin = settingsAdmin();
    $token = auth('api')->login($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson('/api/v1/admin/settings/free.ads_count', ['value' => 8])
        ->assertOk();

    $entry = AuditLog::where('action', 'setting.updated')->firstOrFail();

    expect($entry->actor_id)->toBe($admin->id)
        ->and($entry->old_values)->toMatchArray(['value' => 5])
        ->and($entry->new_values)->toMatchArray(['value' => 8]);
});

it('refuses an unknown setting', function () {
    $admin = settingsAdmin();
    $token = auth('api')->login($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson('/api/v1/admin/settings/does.not.exist', ['value' => 1])
        ->assertNotFound();
});

it('refuses a value of the wrong type', function () {
    $admin = settingsAdmin();
    $token = auth('api')->login($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson('/api/v1/admin/settings/content.media_max_images', ['value' => 'lots'])
        ->assertStatus(422);

    expect(Setting::where('key', 'content.media_max_images')->value('value'))->toBe('10');
});

it('refuses the settings screen to an admin without settings.manage', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('audit.view');
    $token = auth('api')->login($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/admin/settings')
        ->assertForbidden();
});
