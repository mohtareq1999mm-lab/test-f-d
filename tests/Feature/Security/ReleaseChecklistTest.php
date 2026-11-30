<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E11-06: the security checklist before launch
|--------------------------------------------------------------------------
|
| Permissions on the server, attempt limits on the doors that guess a secret,
| contact details closed to visitors, and one user never inside another user's
| data.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

it('rate limits password attempts', function () {
    for ($i = 0; $i < 5; $i++) {
        withAuth([])->postJson('/api/v1/auth/login', [
            'identifier' => 'someone@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    withAuth([])->postJson('/api/v1/auth/login', [
        'identifier' => 'someone@example.test',
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

it('rate limits asking for a new verification code', function () {
    // Five attempts in ten minutes is the ceiling; the sixth is refused by the
    // limiter, before the controller's own cooldown is even consulted.
    for ($i = 0; $i < 5; $i++) {
        withAuth([])->postJson('/api/v1/auth/register/resend', ['identifier' => 'someone@example.test']);
    }

    withAuth([])->postJson('/api/v1/auth/register/resend', ['identifier' => 'someone@example.test'])
        ->assertStatus(429);
});

it('rate limits coupon guesses', function () {
    $user = User::factory()->create();
    $package = adPackage();

    for ($i = 0; $i < 10; $i++) {
        withAuth(authHeaders($user))->postJson('/api/v1/my/coupons/preview', [
            'package_id' => $package->getKey(),
            'coupon_code' => 'GUESS'.$i,
        ]);
    }

    withAuth(authHeaders($user))->postJson('/api/v1/my/coupons/preview', [
        'package_id' => $package->getKey(),
        'coupon_code' => 'GUESS11',
    ])->assertStatus(429);
});

it('keeps the admin areas behind their permission on the server', function () {
    $plain = User::factory()->create();
    $headers = authHeaders($plain);
    $ad = paidLiveAd($this->adminHeaders, $this->category);

    withAuth($headers)->getJson('/api/v1/admin/ads')->assertForbidden();
    withAuth($headers)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertForbidden();
    withAuth($headers)->postJson('/api/v1/admin/report-reasons', ['name' => ['ar' => 'سوء']])->assertForbidden();
    withAuth($headers)->getJson('/api/v1/admin/reports')->assertForbidden();
});

it('keeps the contact details away from a logged-out visitor', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);

    withAuth([])->getJson("/api/v1/ads/{$ad->getKey()}/contact")->assertUnauthorized();

    expect($ad->whatsapp_number)->not->toBeNull();
});

it('keeps one user out of another user ad', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);
    $stranger = User::factory()->create();

    withAuth(authHeaders($stranger))->patchJson("/api/v1/my/ads/{$ad->getKey()}", ['title' => ['ar' => 'x']])
        ->assertForbidden();

    withAuth(authHeaders($stranger))->deleteJson("/api/v1/my/ads/{$ad->getKey()}")->assertForbidden();
});
