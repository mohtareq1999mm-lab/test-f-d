<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E4-06: moving a free ad into a package
|--------------------------------------------------------------------------
|
| The ad is not rewritten: its content is already approved, so nothing goes
| back to review. Its duration stops being its own and follows the
| subscription, and the free place opens at once for the next free ad.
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
});

function liveFreeAd(array $headers, $category): Ad
{
    $ad = submitAd($headers, $category);

    withAuth(authHeaders(adAdmin()))
        ->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")
        ->assertOk();

    return $ad->refresh();
}

function freeAllowanceFor(array $headers): array
{
    return withAuth($headers)->getJson('/api/v1/my/ads/allowance')->assertOk()->json('data');
}

it('moves a live free ad into a package without review', function () {
    $ad = liveFreeAd($this->ownerHeaders, $this->category);
    $subscription = adSubscription($this->owner);

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/package")
        ->assertOk()
        ->assertJsonPath('data.funding', 'package');

    $ad->refresh();

    expect($ad->funding_source->value)->toBe('package')
        ->and($ad->subscription_id)->toBe($subscription->getKey())
        ->and($ad->package_slot_id)->not->toBeNull()
        ->and($ad->status)->toBe(AdStatus::Live)
        ->and($ad->expires_at)->toBeNull()
        ->and($ad->approvedContent()->exists())->toBeTrue()
        ->and($ad->pendingContent()->exists())->toBeFalse();
});

it('starts the subscription when this is its first paid ad', function () {
    $ad = liveFreeAd($this->ownerHeaders, $this->category);
    $subscription = adSubscription($this->owner);

    expect($subscription->status)->toBe(SubscriptionStatus::Approved);

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/package")->assertOk();

    $subscription->refresh();

    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->starts_at)->not->toBeNull()
        ->and($subscription->ends_at)->not->toBeNull()
        ->and($subscription->remainingAds())->toBe(2);
});

it('reopens the free place at once', function () {
    liveFreeAd($this->ownerHeaders, $this->category);

    expect(freeAllowanceFor($this->ownerHeaders)['remaining'])->toBe(4);

    $ad = Ad::query()->latest('id')->firstOrFail();

    adSubscription($this->owner);

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/package")->assertOk();

    expect(freeAllowanceFor($this->ownerHeaders)['remaining'])->toBe(5);

    // The next free ad takes the reopened place with a fresh duration.
    $second = liveFreeAd($this->ownerHeaders, $this->category);

    expect($second->funding_source->value)->toBe('free')
        ->and(abs($second->expires_at->diffInDays($second->published_at)))->toBeGreaterThan(29.0)
        ->and(freeAllowanceFor($this->ownerHeaders)['remaining'])->toBe(4);
});

it('keeps a paused ad paused and does not start the clock', function () {
    $ad = liveFreeAd($this->ownerHeaders, $this->category);

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/pause")->assertOk();

    $subscription = adSubscription($this->owner);

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/package")->assertOk();

    expect($ad->refresh()->status)->toBe(AdStatus::Paused)
        ->and($subscription->refresh()->status)->toBe(SubscriptionStatus::Approved);
});

it('brings an expired free ad back under the package', function () {
    $ad = liveFreeAd($this->ownerHeaders, $this->category);

    $ad->forceFill(['status' => AdStatus::Expired])->save();

    adSubscription($this->owner);

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/package")->assertOk();

    expect($ad->refresh()->status)->toBe(AdStatus::Live)
        ->and($ad->expires_at)->toBeNull();
});

it('refuses an ad that has not been approved', function () {
    $ad = submitAd($this->ownerHeaders, $this->category);
    adSubscription($this->owner);

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/package")
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad');

    expect($ad->refresh()->funding_source->value)->toBe('free');
});

it('refuses when no subscription has an ad left', function () {
    $ad = liveFreeAd($this->ownerHeaders, $this->category);

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/package")
        ->assertStatus(422)
        ->assertJsonValidationErrors('subscription_id');

    expect($ad->refresh()->funding_source->value)->toBe('free');
});

it('refuses another user\'s ad', function () {
    $ad = liveFreeAd($this->ownerHeaders, $this->category);

    $stranger = User::factory()->create();
    adSubscription($stranger);

    withAuth(authHeaders($stranger))
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/package")
        ->assertForbidden();
});

it('moves an ad under the subscription the owner names', function () {
    $ad = liveFreeAd($this->ownerHeaders, $this->category);

    $first = adSubscription($this->owner);
    $second = adSubscription($this->owner);

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/package", ['subscription_id' => $second->getKey()])
        ->assertOk();

    expect($ad->refresh()->subscription_id)->toBe($second->getKey())
        ->and($first->refresh()->status)->toBe(SubscriptionStatus::Approved)
        ->and($second->refresh()->status)->toBe(SubscriptionStatus::Active);
});
