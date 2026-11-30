<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Accounts\Domain\Enums\GrantStatus;
use App\Modules\Accounts\Jobs\RenewFreeForChunk;
use App\Modules\Accounts\Jobs\RunFreeGrant;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Accounts\Services\FreeGrantService;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

/*
|--------------------------------------------------------------------------
| The free ads screen and its two buttons
|--------------------------------------------------------------------------
|
| The free ads are not a package: one screen owns their number, duration,
| placement and each place's media limits. The renew button resets the places
| for everyone registered today, in chunks, and the activate switch hands them
| to every new registration.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('settings.manage');
    $this->adminHeaders = authHeaders($this->admin);
});

function remainingFree(array $headers): int
{
    return withAuth($headers)->getJson('/api/v1/my/ads/allowance')->assertOk()->json('data.remaining');
}

it('shows the free ads settings and their places', function () {
    withAuth($this->adminHeaders)
        ->getJson('/api/v1/admin/free-allowance')
        ->assertOk()
        ->assertJsonPath('data.settings.ads_count', 5)
        ->assertJsonPath('data.settings.duration_days', 30)
        ->assertJsonPath('data.settings.auto_grant', false)
        ->assertJsonPath('data.settings.home_ads_count', 0)
        ->assertJsonCount(5, 'data.places');
});

it('adds and removes places when the count changes', function () {
    withAuth($this->adminHeaders)
        ->patchJson('/api/v1/admin/free-allowance', ['ads_count' => 2])
        ->assertOk()
        ->assertJsonCount(2, 'data.places');

    expect(FreePlace::query()->orderBy('position')->pluck('position')->all())->toBe([1, 2]);

    withAuth($this->adminHeaders)
        ->patchJson('/api/v1/admin/free-allowance', ['ads_count' => 4])
        ->assertOk()
        ->assertJsonCount(4, 'data.places');

    expect(FreePlace::query()->orderBy('position')->pluck('position')->all())->toBe([1, 2, 3, 4]);
});

it('sets where the free ads appear', function () {
    withAuth($this->adminHeaders)
        ->patchJson('/api/v1/admin/free-allowance', [
            'home_ads_count' => 2,
            'top_of_category' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.settings.home_ads_count', 2)
        ->assertJsonPath('data.settings.top_of_category', true);
});

it('gives a new registration the free places while activate is on', function () {
    Notification::fake();

    withAuth($this->adminHeaders)
        ->patchJson('/api/v1/admin/free-allowance', ['auto_grant' => true])
        ->assertOk();

    $this->postJson('/api/v1/auth/register', [
        'email' => 'sara@example.com',
        'mobile' => '+201001234567',
        'password' => 'Correct-Horse-9',
        'area' => 'Giza',
        'terms_version' => '2026-11-01',
    ])->assertCreated();

    $user = User::query()->where('email', 'sara@example.com')->firstOrFail();
    $user->forceFill(['status' => UserStatus::Active, 'email_verified_at' => now()])->save();

    expect($user->free_granted_at)->not->toBeNull()
        ->and($user->free_cycle_started_on?->toDateString())->toBe(now()->toDateString())
        ->and(remainingFree(authHeaders($user)))->toBe(5);
});

it('leaves a new registration without free places while activate is off', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', [
        'email' => 'omar@example.com',
        'mobile' => '+201001234568',
        'password' => 'Correct-Horse-9',
        'area' => 'Giza',
        'terms_version' => '2026-11-01',
    ])->assertCreated();

    $user = User::query()->where('email', 'omar@example.com')->firstOrFail();
    $user->forceFill(['status' => UserStatus::Active, 'email_verified_at' => now()])->save();

    expect($user->free_granted_at)->toBeNull()
        ->and(remainingFree(authHeaders($user)))->toBe(0);
});

it('renews the free places of every registered user', function () {
    $used = User::factory()->create(['free_cycle_started_on' => now()->subMonthNoOverflow()->toDateString()]);
    $fresh = User::factory()->create();

    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/free-allowance/renew')
        ->assertStatus(202)
        ->assertJsonPath('data.status', 'queued');

    $grant = FreeGrant::query()->latest('id')->firstOrFail();

    expect($grant->status)->toBe(GrantStatus::Completed)
        ->and($grant->granted_count)->toBe(User::query()->count())
        ->and($used->refresh()->free_cycle_started_on?->toDateString())->toBe(now()->toDateString())
        ->and($fresh->refresh()->free_cycle_started_on?->toDateString())->toBe(now()->toDateString())
        ->and(remainingFree(authHeaders($used)))->toBe(5);

    $this->assertDatabaseHas('audit_logs', ['action' => 'free.grant_started']);
});

it('refuses a second run while one is going and abandons it on force', function () {
    Queue::fake();

    withAuth($this->adminHeaders)->postJson('/api/v1/admin/free-allowance/renew')->assertStatus(202);

    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/free-allowance/renew')
        ->assertStatus(422)
        ->assertJsonValidationErrors('force');

    $stuck = FreeGrant::query()->latest('id')->firstOrFail();

    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/free-allowance/renew', ['force' => true])
        ->assertStatus(202);

    expect($stuck->refresh()->status)->toBe(GrantStatus::Abandoned);

    Queue::assertPushed(RunFreeGrant::class, 2);
});

it('does nothing twice in the same day for the same user', function () {
    $user = User::factory()->create();
    $grant = FreeGrant::query()->create([
        'status' => GrantStatus::Running,
        'total_users' => 1,
    ]);

    $chunk = new RenewFreeForChunk($grant->getKey(), [$user->getKey()]);

    $chunk->handle(app(FreeGrantService::class));
    $cycle = $user->refresh()->free_cycle_started_on;

    $chunk->handle(app(FreeGrantService::class));

    expect($user->refresh()->free_cycle_started_on?->toDateString())->toBe($cycle?->toDateString());
});

it('refuses the screen without the settings permission', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    withAuth($headers)->getJson('/api/v1/admin/free-allowance')->assertForbidden();
    withAuth($headers)->patchJson('/api/v1/admin/free-allowance', ['ads_count' => 3])->assertForbidden();
    withAuth($headers)->postJson('/api/v1/admin/free-allowance/renew')->assertForbidden();
});
