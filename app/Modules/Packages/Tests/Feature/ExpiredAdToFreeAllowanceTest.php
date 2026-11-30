<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| An expired ad goes back under the free allowance
|--------------------------------------------------------------------------
|
| The other direction of E4-06: an ad whose paid subscription ended can come
| back free, on the free rules, while the owner still has an unused free place.
| The content is already approved, so nothing goes back to review.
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

    $this->place = FreePlace::query()->where('position', 1)->firstOrFail();
});

/**
 * A paid ad that was approved and then expired with its subscription.
 */
function expiredPaidAd(array $ownerHeaders, array $adminHeaders, $category): Ad
{
    $subscription = adSubscription(User::query()->whereKey(
        withAuth($ownerHeaders)->getJson('/api/v1/me')->json('data.id')
    )->firstOrFail());

    $ad = submitAd($ownerHeaders, $category, ['funding' => 'package']);

    withAuth($adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $ad->forceFill(['status' => AdStatus::Expired, 'expires_at' => now()->subDay()])->save();

    return $ad->refresh();
}

it('brings an expired paid ad back under the free allowance', function () {
    $ad = expiredPaidAd($this->ownerHeaders, $this->adminHeaders, $this->category);

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/free")
        ->assertOk()
        ->assertJsonPath('data.funding', 'free')
        ->assertJsonPath('data.status', 'live');

    $ad->refresh();

    expect($ad->funding_source->value)->toBe('free')
        ->and($ad->subscription_id)->toBeNull()
        ->and($ad->free_place_id)->toBe($this->place->getKey())
        ->and($ad->status)->toBe(AdStatus::Live)
        ->and($ad->free_cycle_started_on)->not->toBeNull()
        ->and(abs($ad->expires_at->diffInDays($ad->published_at)))->toBeGreaterThan(29.0);

    $this->assertDatabaseHas('audit_logs', ['action' => 'ad.moved_to_free_allowance']);
});

it('takes a free place and refuses when none is left', function () {
    $ad = expiredPaidAd($this->ownerHeaders, $this->adminHeaders, $this->category);

    // Use every free place the free package allows.
    $quota = FreePlace::query()->count();

    for ($i = 1; $i < $quota; $i++) {
        submitAd($this->ownerHeaders, $this->category);
    }

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$ad->getKey()}/free")->assertOk();

    expect(withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads/allowance')->json('data.remaining'))->toBe(0);

    $another = expiredPaidAd($this->ownerHeaders, $this->adminHeaders, $this->category);

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$another->getKey()}/free")
        ->assertStatus(422)
        ->assertJsonValidationErrors('funding');
});

it('refuses an ad that is still live', function () {
    $subscription = adSubscription($this->owner);
    $ad = submitAd($this->ownerHeaders, $this->category, ['funding' => 'package']);
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/free")
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad');

    expect($ad->refresh()->funding_source->value)->toBe('package');
});

it('refuses an ad in a restricted category', function () {
    $ad = expiredPaidAd($this->ownerHeaders, $this->adminHeaders, $this->category);

    $this->category->forceFill(['is_restricted' => true])->save();

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/free")
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad');
});

it('refuses an ad whose media does not fit the free package', function () {
    adSubscription($this->owner);

    $payload = adPayload($this->category, ['funding' => 'package']);
    $payload['images'] = [UploadedFile::fake()->create('a.jpg', 50, 'image/jpeg')];

    withAuth($this->ownerHeaders)->post('/api/v1/my/ads', $payload)->assertCreated();

    $ad = Ad::query()->latest('id')->firstOrFail();
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();
    $ad->forceFill(['status' => AdStatus::Expired])->save();

    // The free package now allows no images at all, so the ad cannot come back.
    $this->place->forceFill(['max_images' => 0])->save();

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/free")
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad');
});

it('refuses another user\'s ad', function () {
    $ad = expiredPaidAd($this->ownerHeaders, $this->adminHeaders, $this->category);

    $stranger = User::factory()->create();

    withAuth(authHeaders($stranger))
        ->postJson("/api/v1/my/ads/{$ad->getKey()}/free")
        ->assertForbidden();
});
