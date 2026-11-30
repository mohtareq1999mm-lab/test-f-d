<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\User;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function actingAsAdmin(string ...$permissions): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

it('records who suspended an account, the target and the old and new values', function () {
    $admin = actingAsAdmin('users.manage');
    $user = User::factory()->create();
    $token = auth('api')->login($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/admin/users/{$user->id}/suspend")
        ->assertOk();

    $entry = AuditLog::where('action', 'user.suspended')->firstOrFail();

    expect($entry->actor_id)->toBe($admin->id)
        ->and($entry->target_type)->toBe(User::class)
        ->and($entry->target_id)->toBe((string) $user->id)
        ->and($entry->old_values)->toMatchArray(['status' => 'active'])
        ->and($entry->new_values)->toMatchArray(['status' => 'suspended'])
        ->and($entry->created_at)->not->toBeNull();
});

it('refuses to change or delete an entry', function () {
    AuditLog::create([
        'action' => 'test.action',
        'target_type' => 'thing',
        'target_id' => '1',
        'old_values' => [],
        'new_values' => [],
        'created_at' => now(),
    ]);

    $entry = AuditLog::firstOrFail();

    expect(fn () => $entry->forceFill(['action' => 'tampered'])->save())
        ->toThrow(LogicException::class);

    expect(fn () => $entry->delete())->toThrow(LogicException::class);
});

it('filters the log by action and by date range', function () {
    $admin = actingAsAdmin('audit.view');
    $token = auth('api')->login($admin);

    AuditLog::create(['action' => 'ad.approved', 'target_type' => 'ad', 'target_id' => '1', 'old_values' => [], 'new_values' => [], 'created_at' => now()->subDay()]);
    AuditLog::create(['action' => 'user.suspended', 'target_type' => 'user', 'target_id' => '2', 'old_values' => [], 'new_values' => [], 'created_at' => now()]);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/admin/audit-logs?action=user.suspended')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.action', 'user.suspended');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/admin/audit-logs?from='.urlencode(now()->subHours(2)->toIso8601String()))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('refuses the audit log to an admin without audit.view', function () {
    $admin = actingAsAdmin('users.manage');
    $token = auth('api')->login($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/admin/audit-logs')
        ->assertForbidden();
});
