<?php

use App\Enums\GrantStatus;
use App\Enums\SubscriptionSource;
use App\Enums\SubscriptionStatus;
use App\Jobs\GrantFreePackageChunk;
use App\Jobs\GrantFreePackageToNewUser;
use App\Jobs\RunFreePackageGrant;
use App\Models\Package;
use App\Models\PackageGrant;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Packages\FreePackageGrantService;
use Database\Seeders\FieldTypesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

/*
|--------------------------------------------------------------------------
| The Admin's buttons on the free package
|--------------------------------------------------------------------------
|
| "Grant" hands the free package to every user registered at that moment, in
| chunks, and renews it for the ones who already hold it. "Auto grant" keeps
| handing it to every new registration while it is on. Neither ever gives a
| user two subscriptions from the same run.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('packages.manage');
    $this->adminHeaders = authHeaders($this->admin);

    $this->free = Package::query()->where('is_free', true)->firstOrFail();
});

function freeSubscriptionsOf(User $user): int
{
    return Subscription::query()->where('user_id', $user->getKey())->count();
}

it('grants the free package to every registered user', function () {
    $users = User::factory()->count(3)->create();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")
        ->assertStatus(202)
        ->assertJsonPath('data.status', 'queued')
        ->assertJsonPath('data.total_users', 4);

    $grant = PackageGrant::query()->latest('id')->firstOrFail();

    expect($grant->status)->toBe(GrantStatus::Completed)
        ->and($grant->granted_count)->toBe(4);

    foreach ($users as $user) {
        $subscription = Subscription::query()->where('user_id', $user->getKey())->firstOrFail();

        expect($subscription->package_id)->toBe($this->free->getKey())
            ->and($subscription->status)->toBe(SubscriptionStatus::Active)
            ->and($subscription->source)->toBe(SubscriptionSource::AdminGift)
            ->and($subscription->grant_id)->toBe($grant->getKey())
            ->and($subscription->starts_at)->not->toBeNull()
            ->and($subscription->ends_at)->not->toBeNull();
    }

    $this->assertDatabaseHas('audit_logs', ['action' => 'package.grant_started']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.granted']);
});

it('renews a user who already holds the free package instead of stacking one', function () {
    $user = User::factory()->create();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertStatus(202);

    $first = Subscription::query()->where('user_id', $user->getKey())->firstOrFail();
    $firstEnd = $first->ends_at;

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertStatus(202);

    $after = Subscription::query()->where('user_id', $user->getKey())->get();

    expect($after)->toHaveCount(1)
        ->and($after->first()->ends_at->greaterThan($firstEnd))->toBeTrue()
        ->and($after->first()->status)->toBe(SubscriptionStatus::Active);
});

it('refuses a second run while one is still queued', function () {
    Queue::fake();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertStatus(202);

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")
        ->assertStatus(422)
        ->assertJsonValidationErrors('package');

    Queue::assertPushed(RunFreePackageGrant::class, 1);
});

it('grants a user only once per run, even if the chunk runs twice', function () {
    Queue::fake();

    $user = User::factory()->create();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertStatus(202);

    $grant = PackageGrant::query()->latest('id')->firstOrFail();
    $chunk = new GrantFreePackageChunk($grant->getKey(), [$user->getKey(), $this->admin->getKey()]);

    $chunk->handle(app(FreePackageGrantService::class));
    $chunk->handle(app(FreePackageGrantService::class));

    expect(freeSubscriptionsOf($user))->toBe(1)
        ->and(freeSubscriptionsOf($this->admin))->toBe(1);
});

it('gives a new registration the free package while auto grant is on', function () {
    Notification::fake();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$this->free->getKey()}", ['auto_grant' => true])
        ->assertOk()
        ->assertJsonPath('data.auto_grant', true);

    $this->postJson('/api/v1/auth/register', [
        'email' => 'sara@example.com',
        'mobile' => '+201001234567',
        'password' => 'Correct-Horse-9',
        'area' => 'Giza',
        'terms_version' => '2026-11-01',
    ])->assertCreated();

    $user = User::query()->where('email', 'sara@example.com')->firstOrFail();

    $subscription = Subscription::query()->where('user_id', $user->getKey())->firstOrFail();

    expect($subscription->package_id)->toBe($this->free->getKey())
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->note)->toBe(FreePackageGrantService::AUTO_NOTE);
});

it('leaves a new registration alone while auto grant is off', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', [
        'email' => 'omar@example.com',
        'mobile' => '+201001234568',
        'password' => 'Correct-Horse-9',
        'area' => 'Giza',
        'terms_version' => '2026-11-01',
    ])->assertCreated();

    $user = User::query()->where('email', 'omar@example.com')->firstOrFail();

    expect(Subscription::query()->where('user_id', $user->getKey())->count())->toBe(0);
});

it('does not extend the same registration twice when the job is retried', function () {
    Notification::fake();

    $this->free->forceFill(['auto_grant' => true])->save();

    $user = User::factory()->create();

    $job = new GrantFreePackageToNewUser($user->getKey());
    $job->handle(app(FreePackageGrantService::class));

    $endsAt = Subscription::query()->where('user_id', $user->getKey())->firstOrFail()->ends_at;

    $job->handle(app(FreePackageGrantService::class));

    $subscription = Subscription::query()->where('user_id', $user->getKey())->get();

    expect($subscription)->toHaveCount(1)
        ->and($subscription->first()->ends_at->equalTo($endsAt))->toBeTrue();
});

it('skips a user who already holds the package and has not started it', function () {
    $user = User::factory()->create();

    $paid = adSubscription($user, $this->free);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertStatus(202);

    $subscriptions = Subscription::query()->where('user_id', $user->getKey())->get();

    expect($subscriptions)->toHaveCount(1)
        ->and($subscriptions->first()->getKey())->toBe($paid->getKey())
        ->and($subscriptions->first()->status)->toBe(SubscriptionStatus::Approved);

    $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.grant_skipped']);
});

it('renews a period that already ran out from now', function () {
    $user = User::factory()->create();

    $old = adSubscription($user, $this->free);
    $old->forceFill([
        'status' => SubscriptionStatus::Active,
        'starts_at' => now()->subDays(40),
        'ends_at' => now()->subDays(10),
    ])->save();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertStatus(202);

    $renewed = $old->refresh();

    expect($renewed->status)->toBe(SubscriptionStatus::Active)
        ->and($renewed->ends_at->isFuture())->toBeTrue();
});

it('abandons a stuck run when the admin forces a new one', function () {
    Queue::fake();

    $user = User::factory()->create();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertStatus(202);

    $stuck = PackageGrant::query()->latest('id')->firstOrFail();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant", ['force' => true])
        ->assertStatus(202);

    expect($stuck->refresh()->status)->toBe(GrantStatus::Abandoned);

    // The abandoned run's chunks stop instead of granting behind the new run.
    (new GrantFreePackageChunk($stuck->getKey(), [$user->getKey()]))
        ->handle(app(FreePackageGrantService::class));

    expect(freeSubscriptionsOf($user))->toBe(0);
});

it('refuses granting a paid package to everyone', function () {
    $paid = adPackage();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/packages/{$paid->getKey()}/grant")
        ->assertStatus(422)
        ->assertJsonValidationErrors('package');
});

it('refuses switching auto grant on for a paid package', function () {
    $paid = adPackage();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$paid->getKey()}", ['auto_grant' => true])
        ->assertStatus(422)
        ->assertJsonValidationErrors('auto_grant');
});

it('refuses the buttons without the packages permission', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    withAuth($headers)->postJson("/api/v1/admin/packages/{$this->free->getKey()}/grant")->assertForbidden();
    withAuth($headers)->patchJson("/api/v1/admin/packages/{$this->free->getKey()}", ['auto_grant' => true])->assertForbidden();
});
