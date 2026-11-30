<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-03: the free allowance
|--------------------------------------------------------------------------
|
| Five free ads a month, counted from the day the account was created. An ad
| takes its place when it is sent, a rejected ad gives it back, a deleted or
| expired one does not: its place reopens with the next cycle.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
});

function allowanceFor(array $headers): array
{
    return withAuth($headers)->getJson('/api/v1/my/ads/allowance')->assertOk()->json('data');
}

it('reports the allowance a new account starts with', function () {
    $user = User::factory()->create();

    expect(allowanceFor(authHeaders($user)))->toMatchArray([
        'quota' => 5,
        'used' => 0,
        'remaining' => 5,
        'duration_days' => 30,
        'renews_monthly' => true,
    ]);
});

it('refuses a sixth free ad in the same month', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    foreach (range(1, 5) as $ignored) {
        submitAd($headers, $this->category);
    }

    expect(allowanceFor($headers)['remaining'])->toBe(0);

    withAuth($headers)
        ->postJson('/api/v1/my/ads', adPayload($this->category))
        ->assertStatus(422)
        ->assertJsonValidationErrors('funding');
});

it('counts the cycle from the day the account was created', function () {
    $user = User::factory()->create([
        'created_at' => '2026-01-10 09:00:00',
        'free_cycle_started_on' => '2026-01-10',
    ]);

    $this->travelTo('2026-02-05 12:00:00');

    $headers = authHeaders($user);
    $ad = submitAd($headers, $this->category);

    expect($ad->free_cycle_started_on->toDateString())->toBe('2026-01-10')
        ->and(allowanceFor($headers)['cycle_started_on'])->toBe('2026-01-10')
        ->and(allowanceFor($headers)['cycle_ends_on'])->toBe('2026-02-09');

    $this->travelTo('2026-02-10 12:00:00');

    expect(allowanceFor(authHeaders($user)))->toMatchArray([
        'cycle_started_on' => '2026-02-10',
        'used' => 0,
        'remaining' => 5,
    ]);
});

it('gives the place back when a never live ad is deleted', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    // Still pending, so it never went live: deleting it is free.
    $ad = submitAd($headers, $this->category);

    withAuth($headers)->deleteJson("/api/v1/my/ads/{$ad->getKey()}")->assertOk();

    expect(allowanceFor($headers)['remaining'])->toBe(5);
});

it('refuses deleting a live ad, and gives the place back once it is paused', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    $ad = submitAd($headers, $this->category);

    withAuth(authHeaders(adAdmin()))
        ->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")
        ->assertOk();

    withAuth($headers)
        ->deleteJson("/api/v1/my/ads/{$ad->getKey()}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad');

    withAuth($headers)->postJson("/api/v1/my/ads/{$ad->getKey()}/pause")->assertOk();
    withAuth($headers)->deleteJson("/api/v1/my/ads/{$ad->getKey()}")->assertOk();

    expect(allowanceFor($headers)['remaining'])->toBe(5);
});

it('does not hand the place back when an ad expires', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);
    $admin = adAdmin();

    $ad = submitAd($headers, $this->category);

    withAuth(authHeaders($admin))->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    // The ad's time ends without leaving the month it took its place in.
    $ad->forceFill(['expires_at' => now()->subDay()])->save();

    $this->artisan('ads:expire')->assertSuccessful();

    expect($ad->refresh()->status->value)->toBe('expired')
        ->and(allowanceFor(authHeaders($user))['remaining'])->toBe(4);
});

it('reopens the place in the next cycle', function () {
    $user = User::factory()->create([
        'created_at' => '2026-01-10 09:00:00',
        'free_cycle_started_on' => '2026-01-10',
    ]);
    $headers = authHeaders($user);

    $this->travelTo('2026-01-20 12:00:00');

    $ad = submitAd(authHeaders($user), $this->category);

    withAuth(authHeaders($user))->deleteJson("/api/v1/my/ads/{$ad->getKey()}")->assertOk();

    // Deleting gives the place back at once, and the next cycle starts full.
    expect(allowanceFor(authHeaders($user))['remaining'])->toBe(5);

    $this->travelTo('2026-02-11 12:00:00');

    expect(allowanceFor(authHeaders($user))['remaining'])->toBe(5);
});
