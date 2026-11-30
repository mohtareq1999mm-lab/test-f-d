<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Notifications\SubscriptionGifted;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E4-07: the Admin gives a user a package
|--------------------------------------------------------------------------
|
| A gift is a normal subscription with no payment and no invoice: the Admin
| picks the user, the package, the start and the end, and the user hears about
| it in the app and by email.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('packages.manage');
    $this->adminHeaders = authHeaders($this->admin);

    $this->user = User::factory()->create();
    $this->package = adPackage();
});

it('gives a user a package for the period the admin picked', function () {
    Notification::fake();

    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/subscriptions', [
            'user_id' => $this->user->getKey(),
            'package_id' => $this->package->getKey(),
            'starts_at' => '2026-12-01',
            'ends_at' => '2026-12-15',
            'note' => 'هدية ترحيب',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.source', 'admin_gift');

    $subscription = Subscription::query()->where('user_id', $this->user->getKey())->firstOrFail();

    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->source)->toBe(SubscriptionSource::AdminGift)
        ->and($subscription->granted_by)->toBe($this->admin->getKey())
        ->and($subscription->note)->toBe('هدية ترحيب')
        ->and(app(BusinessClock::class)->businessDate($subscription->starts_at))->toBe('2026-12-01')
        ->and(app(BusinessClock::class)->businessDate($subscription->ends_at))->toBe('2026-12-15');

    $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.created']);
});

it('tells the user in the app and by email', function () {
    Notification::fake();

    withAuth($this->adminHeaders)->postJson('/api/v1/admin/subscriptions', [
        'user_id' => $this->user->getKey(),
        'package_id' => $this->package->getKey(),
        'starts_at' => now()->toDateString(),
    ])->assertCreated();

    Notification::assertSentTo(
        $this->user,
        SubscriptionGifted::class,
        fn (SubscriptionGifted $notification, array $channels) => in_array('database', $channels, true)
            && in_array('mail', $channels, true),
    );
});

it('ends the gift at the end the admin picked', function () {
    Notification::fake();

    withAuth($this->adminHeaders)->postJson('/api/v1/admin/subscriptions', [
        'user_id' => $this->user->getKey(),
        'package_id' => $this->package->getKey(),
        'starts_at' => now()->subDays(2)->toDateString(),
        'ends_at' => now()->subDay()->toDateString(),
    ])->assertCreated();

    $subscription = Subscription::query()->where('user_id', $this->user->getKey())->firstOrFail();

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Ended);
});

it('refuses an end before the start', function () {
    Notification::fake();

    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/subscriptions', [
            'user_id' => $this->user->getKey(),
            'package_id' => $this->package->getKey(),
            'starts_at' => '2026-12-15',
            'ends_at' => '2026-12-01',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('ends_at');

    expect(Subscription::query()->count())->toBe(0);
});

it('does not let a gift dated in the future fund an ad yet', function () {
    Notification::fake();

    withAuth($this->adminHeaders)->postJson('/api/v1/admin/subscriptions', [
        'user_id' => $this->user->getKey(),
        'package_id' => $this->package->getKey(),
        'starts_at' => now()->addWeek()->toDateString(),
    ])->assertCreated();

    withAuth(authHeaders($this->user))
        ->postJson('/api/v1/my/ads', adPayload($this->category, ['funding' => 'package']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('funding');
});

it('lets a gift that already started fund an ad', function () {
    Notification::fake();

    withAuth($this->adminHeaders)->postJson('/api/v1/admin/subscriptions', [
        'user_id' => $this->user->getKey(),
        'package_id' => $this->package->getKey(),
        'starts_at' => now()->subDay()->toDateString(),
    ])->assertCreated();

    withAuth(authHeaders($this->user))
        ->postJson('/api/v1/my/ads', adPayload($this->category, ['funding' => 'package']))
        ->assertCreated();
});

it('lists a user\'s subscriptions for the admin', function () {
    Notification::fake();

    withAuth($this->adminHeaders)->postJson('/api/v1/admin/subscriptions', [
        'user_id' => $this->user->getKey(),
        'package_id' => $this->package->getKey(),
        'starts_at' => now()->toDateString(),
    ])->assertCreated();

    $other = User::factory()->create();
    adSubscription($other);

    $response = withAuth($this->adminHeaders)
        ->getJson("/api/v1/admin/subscriptions?user_id={$this->user->getKey()}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.package.id'))->toBe($this->package->getKey());
});

it('refuses a gift without the packages permission', function () {
    Notification::fake();

    withAuth(authHeaders($this->user))
        ->postJson('/api/v1/admin/subscriptions', [
            'user_id' => $this->user->getKey(),
            'package_id' => $this->package->getKey(),
            'starts_at' => now()->toDateString(),
        ])
        ->assertForbidden();

    expect(Subscription::query()->count())->toBe(0);
});
