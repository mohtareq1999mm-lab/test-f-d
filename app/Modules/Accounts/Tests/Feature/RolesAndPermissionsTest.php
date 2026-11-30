<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Core\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function adminWith(string ...$permissions): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

function asUser(User $user, string $method, string $uri, array $payload = [])
{
    $token = auth('api')->login($user);

    return test()->withHeader('Authorization', "Bearer {$token}")->json($method, $uri, $payload);
}

it('creates a permission for every admin area', function () {
    expect(Permission::pluck('name')->all())
        ->toContain('ads.manage')
        ->toContain('payments.manage')
        ->toContain('packages.manage')
        ->toContain('coupons.manage')
        ->toContain('placement.manage')
        ->toContain('content.manage')
        ->toContain('settings.manage')
        ->toContain('users.manage')
        ->toContain('roles.manage')
        ->toContain('audit.view');
});

it('lets a user with roles.manage create a role from a set of permissions', function () {
    $admin = adminWith('roles.manage');

    asUser($admin, 'POST', '/api/v1/admin/roles', [
        'name' => 'placement-editor',
        'permissions' => ['content.manage', 'placement.manage'],
    ])->assertCreated()
        ->assertJsonPath('data.name', 'placement-editor');

    $role = Role::where('name', 'placement-editor')->firstOrFail();

    expect($role->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['content.manage', 'placement.manage']);
});

it('refuses the API, not only the button, when the permission is missing', function () {
    $plainUser = User::factory()->create();

    asUser($plainUser, 'POST', '/api/v1/admin/roles', [
        'name' => 'sneaky',
        'permissions' => ['users.manage'],
    ])->assertForbidden();

    expect(Role::where('name', 'sneaky')->exists())->toBeFalse();
});

it('gives a user the permissions of the role it holds', function () {
    $admin = adminWith('users.manage', 'roles.manage');
    $user = User::factory()->create();

    asUser($admin, 'PUT', "/api/v1/admin/users/{$user->id}/roles", ['roles' => ['moderator']])
        ->assertOk();

    $user->refresh();

    expect($user->hasRole('moderator'))->toBeTrue()
        ->and($user->can('ads.manage'))->toBeTrue();
});

it('refuses an unknown permission in a role', function () {
    $admin = adminWith('roles.manage');

    asUser($admin, 'POST', '/api/v1/admin/roles', [
        'name' => 'broken',
        'permissions' => ['not.a.permission'],
    ])->assertStatus(422);
});

it('lists roles with their permissions for an authorised admin', function () {
    $admin = adminWith('roles.manage');

    asUser($admin, 'GET', '/api/v1/admin/roles')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'name', 'permissions']]]);
});
