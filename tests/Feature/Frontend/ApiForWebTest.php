<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Notifications\AdApproved;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Models\Review;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| What the web client needs from the API
|--------------------------------------------------------------------------
|
| The Next.js front end cannot read a role, a draft or a review queue it is
| not told about, so the API answers those questions here.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');
});

it('tells the signed-in user its roles and permissions', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('ads.manage');

    $response = withAuth(authHeaders($user))->getJson('/api/v1/me')->assertOk();

    expect($response->json('data.permissions'))->toContain('ads.manage')
        ->and($response->json('data.roles'))->toBeArray();
});

it('sends the roles with the login session too', function () {
    $user = User::factory()->create(['password' => bcrypt('secret-123')]);
    $user->givePermissionTo('payments.manage');

    withAuth([])->postJson('/api/v1/auth/login', [
        'identifier' => $user->email,
        'password' => 'secret-123',
    ])->assertOk()
        ->assertJsonPath('data.permissions.0', 'payments.manage');
});

it('shows an owner the draft the edit form has to edit', function () {
    $category = adCategory();
    $owner = User::factory()->create();
    $ad = submitAd(authHeaders($owner), $category);

    $response = withAuth(authHeaders($owner))
        ->getJson("/api/v1/my/ads/{$ad->getKey()}")
        ->assertOk();

    expect($response->json('data.id'))->toBe($ad->getKey())
        ->and($response->json('data.status'))->toBe(AdStatus::Pending->value)
        ->and($response->json('data.values'))->toBeArray()
        ->and($response->json('data.price'))->toBeNull();
});

it('keeps another user out of the owner detail', function () {
    $category = adCategory();
    $ad = submitAd(authHeaders(User::factory()->create()), $category);

    withAuth(authHeaders(User::factory()->create()))
        ->getJson("/api/v1/my/ads/{$ad->getKey()}")
        ->assertForbidden();
});

it('lists users for the admin screens and filters them', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo('users.manage');

    User::factory()->create(['name' => 'Mona Hassan', 'email' => 'mona@example.com']);

    $response = withAuth(authHeaders($admin))
        ->getJson('/api/v1/admin/users?q=mona')
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.email'))->toBe('mona@example.com')
        ->and($response->json('data.0.roles'))->toBeArray();
});

it('keeps the user list away from an admin without users.manage', function () {
    withAuth(authHeaders(adAdmin()))->getJson('/api/v1/admin/users')->assertForbidden();
});

it('counts what is waiting on the admin dashboard', function () {
    $category = adCategory();
    $owner = User::factory()->create();

    $ad = submitAd(authHeaders($owner), $category);

    Review::query()->create([
        'ad_id' => $ad->getKey(),
        'user_id' => $owner->getKey(),
        'ad_rating' => 4,
        'comment' => 'جيد',
    ]);

    Report::query()->create([
        'ad_id' => $ad->getKey(),
        'user_id' => $owner->getKey(),
        'note' => 'مخالف',
    ]);

    $package = adPackage();

    PaymentRequest::query()->create([
        'user_id' => $owner->getKey(),
        'package_id' => $package->getKey(),
        'package_name' => ['ar' => 'باقة', 'en' => 'Package'],
        'price' => 500,
        'total_amount' => 500,
        'status' => 'pending',
    ]);

    $response = withAuth(authHeaders(adAdmin()))
        ->getJson('/api/v1/admin/dashboard')
        ->assertOk();

    expect($response->json('data.ads.pending'))->toBe(1)
        ->and($response->json('data.reviews.pending'))->toBe(1)
        ->and($response->json('data.reports.open'))->toBe(1)
        ->and($response->json('data.payments.pending'))->toBe(1)
        ->and($response->json('data.users.total'))->toBeGreaterThan(0);
});

it('filters the notification inbox to the unread ones', function () {
    $user = User::factory()->create();
    $category = adCategory();
    $ad = submitAd(authHeaders($user), $category);
    $user->notify(new AdApproved($ad));

    $response = withAuth(authHeaders($user))
        ->getJson('/api/v1/notifications?unread=1')
        ->assertOk();

    expect($response->json('meta.unread_count'))->toBe(1);
});

it('tells a signed-out screen which terms version a registration accepts', function () {
    withAuth([])->getJson('/api/v1/config')->assertOk()
        ->assertJsonStructure(['data' => ['terms_version', 'locales', 'default_locale', 'currency']]);
});
