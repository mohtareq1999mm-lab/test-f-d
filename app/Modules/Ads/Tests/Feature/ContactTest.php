<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-06: contact details
|--------------------------------------------------------------------------
|
| The numbers live on the account, not in the ad body. A buyer with an account
| sees the ones the advertiser chose to show, and every reveal is recorded so
| the advertiser can see how many people asked.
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

    $this->buyer = User::factory()->create();
    $this->buyerHeaders = authHeaders($this->buyer);

    $this->ad = submitAd($this->ownerHeaders, $this->category, [
        'contact_whatsapp' => true,
        'whatsapp_number' => '+201000000003',
        'contact_phone' => true,
        'phone_number' => '+201000000004',
    ]);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")->assertOk();
});

it('asks for an account before it shows a number', function () {
    forgetGuards();
    $this->flushHeaders();

    $this->getJson("/api/v1/ads/{$this->ad->getKey()}/contact")->assertUnauthorized();
});

it('shows the numbers the advertiser chose to show', function () {
    withAuth($this->buyerHeaders)
        ->getJson("/api/v1/ads/{$this->ad->getKey()}/contact")
        ->assertOk()
        ->assertJsonPath('data.whatsapp', '+201000000003')
        ->assertJsonPath('data.phone', '+201000000004');
});

it('hides the number the advertiser turned off', function () {
    $ad = submitAd($this->ownerHeaders, $this->category, [
        'contact_whatsapp' => false,
        'whatsapp_number' => null,
        'contact_phone' => true,
        'phone_number' => '+201000000004',
    ]);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    withAuth($this->buyerHeaders)
        ->getJson("/api/v1/ads/{$ad->getKey()}/contact")
        ->assertOk()
        ->assertJsonPath('data.whatsapp', null)
        ->assertJsonPath('data.phone', '+201000000004');
});

it('never puts a number in the public ad body', function () {
    $body = withAuth([])->getJson('/api/v1/ads/'.$this->ad->address())->assertOk()->json('data');

    expect(json_encode($body, JSON_UNESCAPED_UNICODE))->not->toContain('+201000000003')
        ->and(json_encode($body, JSON_UNESCAPED_UNICODE))->not->toContain('+201000000004')
        ->and($body['contact'])->toBe(['whatsapp' => true, 'phone' => true]);
});

it('records that a buyer asked for the number', function () {
    withAuth($this->buyerHeaders)
        ->postJson("/api/v1/ads/{$this->ad->getKey()}/contact-events", ['type' => 'whatsapp'])
        ->assertCreated();

    $this->assertDatabaseHas('ad_contact_events', [
        'ad_id' => $this->ad->getKey(),
        'user_id' => $this->buyer->getKey(),
        'type' => 'whatsapp',
    ]);
});

it('refuses an event type it does not know', function () {
    withAuth($this->buyerHeaders)
        ->postJson("/api/v1/ads/{$this->ad->getKey()}/contact-events", ['type' => 'carrier_pigeon'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('type');
});

it('shows no contact details for an ad that is not live', function () {
    $pending = submitAd($this->ownerHeaders, $this->category);

    withAuth($this->buyerHeaders)
        ->getJson("/api/v1/ads/{$pending->getKey()}/contact")
        ->assertNotFound();
});
