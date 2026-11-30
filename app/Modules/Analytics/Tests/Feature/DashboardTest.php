<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E10-03: the advertiser dashboard
|--------------------------------------------------------------------------
|
| One place with the ads, what waits for approval, the package, the requests,
| the invoices and the numbers for each ad. Numbers only, never who contacted.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
    $this->ad = paidLiveAd($this->adminHeaders, $this->category);
});

it('shows my ads with their status and the numbers behind them', function () {
    $owner = $this->ad->user;
    $visitor = User::factory()->create();

    withAuth([])->withHeader('X-Visitor-Token', 'v-1')->getJson('/api/v1/ads/'.$this->ad->address())->assertOk();
    withAuth([])->withHeader('X-Visitor-Token', 'v-2')->getJson('/api/v1/ads/'.$this->ad->address())->assertOk();

    AdContactEvent::create(['ad_id' => $this->ad->getKey(), 'user_id' => $visitor->getKey(), 'type' => AdContactEvent::TYPE_REVEAL]);
    AdContactEvent::create(['ad_id' => $this->ad->getKey(), 'user_id' => $visitor->getKey(), 'type' => AdContactEvent::TYPE_WHATSAPP]);

    $response = withAuth(authHeaders($owner))->getJson('/api/v1/my/dashboard')->assertOk();

    $row = collect($response->json('data.ads'))->firstWhere('id', $this->ad->getKey());

    expect($row['status'])->toBe('live')
        ->and($row['waiting_for_approval'])->toBeFalse()
        ->and($row['stats']['visitors'])->toBe(2)
        ->and($row['stats']['contact_reveals'])->toBe(1)
        ->and($row['stats']['whatsapp_clicks'])->toBe(1)
        ->and($row['stats']['call_clicks'])->toBe(0)
        ->and($response->json('data.allowance'))->toBeArray()
        ->and($response->json('data.package'))->not->toBeNull()
        ->and($response->json('data.package.ends_at'))->not->toBeNull();
});

it('marks an ad whose edit is waiting for approval', function () {
    $owner = $this->ad->user;

    withAuth(authHeaders($owner))->patchJson('/api/v1/my/ads/'.$this->ad->getKey(), adPayload($this->category, [
        'title' => ['ar' => 'عنوان جديد', 'en' => 'New title'],
    ]))->assertOk();

    $response = withAuth(authHeaders($owner))->getJson('/api/v1/my/dashboard')->assertOk();

    $row = collect($response->json('data.ads'))->firstWhere('id', $this->ad->getKey());

    expect($row['waiting_for_approval'])->toBeTrue();
});

it('never shows another advertiser ads or their numbers', function () {
    $stranger = User::factory()->create();

    $response = withAuth(authHeaders($stranger))->getJson('/api/v1/my/dashboard')->assertOk();

    expect(collect($response->json('data.ads'))->pluck('id')->all())->not->toContain($this->ad->getKey());
});

it('requires a login', function () {
    withAuth([])->getJson('/api/v1/my/dashboard')->assertUnauthorized();
});
