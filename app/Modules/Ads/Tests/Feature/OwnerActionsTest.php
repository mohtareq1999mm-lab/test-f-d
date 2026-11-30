<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-05: the owner's hand on an ad
|--------------------------------------------------------------------------
|
| Pause and resume, delete (kept a month, then gone), and the two scheduled
| commands that end an ad's time and clear what was deleted.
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

    $this->ad = submitAd($this->ownerHeaders, $this->category);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")->assertOk();

    $this->ad->refresh();
});

it('hides a paused ad and shows it again when resumed', function () {
    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$this->ad->getKey()}/pause")
        ->assertOk()
        ->assertJsonPath('data.status', 'paused');

    withAuth([])->getJson('/api/v1/ads')->assertOk()->assertJsonCount(0, 'data');

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/my/ads/{$this->ad->getKey()}/resume")
        ->assertOk()
        ->assertJsonPath('data.status', 'live');

    withAuth([])->getJson('/api/v1/ads')->assertOk()->assertJsonCount(1, 'data');
});

it('refuses to resume an ad whose time ran out', function () {
    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$this->ad->getKey()}/pause")->assertOk();

    $this->travel(31)->days();

    withAuth(authHeaders($this->owner))
        ->postJson("/api/v1/my/ads/{$this->ad->getKey()}/resume")
        ->assertStatus(422);

    expect($this->ad->refresh()->status->value)->toBe('expired');
});

it('refuses deleting a live ad, then deletes it once paused and gives its place back', function () {
    withAuth($this->ownerHeaders)
        ->deleteJson("/api/v1/my/ads/{$this->ad->getKey()}")
        ->assertStatus(422)
        ->assertJsonValidationErrors('ad');

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$this->ad->getKey()}/pause")->assertOk();
    withAuth($this->ownerHeaders)->deleteJson("/api/v1/my/ads/{$this->ad->getKey()}")->assertOk();

    $this->assertSoftDeleted('ads', ['id' => $this->ad->getKey()]);

    withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads')->assertOk()->assertJsonCount(0, 'data');
    withAuth([])->getJson('/api/v1/ads/'.$this->ad->address())->assertNotFound();
    expect(withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads/allowance')->json('data.remaining'))->toBe(5);
});

it('purges an ad deleted more than a month ago', function () {
    $contentId = $this->ad->contents()->value('id');

    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$this->ad->getKey()}/pause")->assertOk();
    withAuth($this->ownerHeaders)->deleteJson("/api/v1/my/ads/{$this->ad->getKey()}")->assertOk();

    $this->travel(32)->days();

    $this->artisan('ads:purge')->assertSuccessful();

    $this->assertDatabaseMissing('ads', ['id' => $this->ad->getKey()]);
    $this->assertDatabaseMissing('ad_contents', ['ad_id' => $this->ad->getKey()]);
    $this->assertDatabaseMissing('ad_field_values', ['ad_content_id' => $contentId]);
});

it('keeps an ad deleted a few days ago', function () {
    withAuth($this->ownerHeaders)->postJson("/api/v1/my/ads/{$this->ad->getKey()}/pause")->assertOk();
    withAuth($this->ownerHeaders)->deleteJson("/api/v1/my/ads/{$this->ad->getKey()}")->assertOk();

    $this->travel(5)->days();

    $this->artisan('ads:purge')->assertSuccessful();

    $this->assertSoftDeleted('ads', ['id' => $this->ad->getKey()]);
});

it('moves a live ad whose time ran out to expired', function () {
    $this->travel(31)->days();

    $this->artisan('ads:expire')->assertSuccessful();

    expect($this->ad->refresh()->status->value)->toBe('expired');

    withAuth([])->getJson('/api/v1/ads')->assertOk()->assertJsonCount(0, 'data');
});

it('leaves an ad with time left alone', function () {
    $this->travel(10)->days();

    $this->artisan('ads:expire')->assertSuccessful();

    expect($this->ad->refresh()->status->value)->toBe('live');
});

it('refuses to pause or delete someone else\'s ad', function () {
    $other = User::factory()->create();
    $otherHeaders = authHeaders($other);

    withAuth($otherHeaders)->postJson("/api/v1/my/ads/{$this->ad->getKey()}/pause")->assertForbidden();
    withAuth($otherHeaders)->deleteJson("/api/v1/my/ads/{$this->ad->getKey()}")->assertForbidden();

    expect($this->ad->refresh()->status->value)->toBe('live');
});
