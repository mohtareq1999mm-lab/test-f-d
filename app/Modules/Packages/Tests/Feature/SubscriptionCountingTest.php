<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E4-05: the count stays right
|--------------------------------------------------------------------------
|
| Pausing or deleting an ad does not give its place back inside the
| subscription, and the next ad takes the next slot rather than the first one
| again.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->owner = User::factory()->create();
    $this->ownerHeaders = authHeaders($this->owner);

    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);

    $this->subscription = adSubscription($this->owner);
});

function remainingFor(array $headers): int
{
    return withAuth($headers)->getJson('/api/v1/my/subscriptions')->assertOk()->json('data.0.remaining_ads');
}

it('keeps the place of a paused ad', function () {
    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();
    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/pause")->assertOk();

    expect(remainingFor($this->ownerHeaders))->toBe(2);
});

it('gives the place back when a never live ad is deleted', function () {
    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);

    withAuth($this->ownerHeaders)->deleteJson("/api/v1/my/ads/{$ad->getKey()}")->assertOk();

    expect(remainingFor($this->ownerHeaders))->toBe(3);
});

it('refuses deleting a live ad, and gives the place back once it is paused', function () {
    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    withAuth($this->ownerHeaders)
        ->deleteJson("/api/v1/my/ads/{$ad->getKey()}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad');

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/pause")->assertOk();
    withAuth($this->ownerHeaders)->deleteJson("/api/v1/my/ads/{$ad->getKey()}")->assertOk();

    expect(remainingFor($this->ownerHeaders))->toBe(3);
});

it('gives each ad its own slot', function () {
    $first = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    $second = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);

    $slots = $this->subscription->package->slots()->orderBy('position')->pluck('id')->all();

    expect($first->package_slot_id)->toBe($slots[0])
        ->and($second->package_slot_id)->toBe($slots[1])
        ->and(remainingFor($this->ownerHeaders))->toBe(1);
});

it('refuses the ad after the package is full', function () {
    foreach (range(1, 3) as $ignored) {
        submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    }

    withAuth($this->ownerHeaders)
        ->postJson('/api/v1/my/ads', adPayload($this->category, ['funding' => 'package']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('funding');
});
