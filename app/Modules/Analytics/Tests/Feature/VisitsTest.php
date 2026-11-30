<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Analytics\Models\AdVisit;
use App\Modules\Analytics\Services\AdStatsService;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E10-01..E10-02: visits and contact actions
|--------------------------------------------------------------------------
|
| A visitor counts once per ad over all time; a registered user is recognised
| by the account and an anonymous visitor by the browser token. The owner and
| known bots never count.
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

function openAd(string $address, array $headers = [], ?string $token = null)
{
    $request = withAuth($headers);

    if ($token !== null) {
        $request = $request->withHeader('X-Visitor-Token', $token);
    }

    return $request->getJson('/api/v1/ads/'.$address);
}

it('counts one visitor however many times the page is opened', function () {
    for ($i = 0; $i < 10; $i++) {
        openAd($this->ad->address(), [], 'browser-token-1')->assertOk();
    }

    expect(AdVisit::count())->toBe(1)
        ->and(AdVisit::firstOrFail()->views)->toBe(10);
});

it('recognises a registered visitor by the account, whatever the token', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    openAd($this->ad->address(), $headers, 'token-a')->assertOk();
    openAd($this->ad->address(), $headers, 'token-b')->assertOk();

    expect(AdVisit::count())->toBe(1)
        ->and(AdVisit::firstOrFail()->user_id)->toBe($user->getKey());
});

it('does not count the owner opening his own ad', function () {
    $owner = $this->ad->user;

    openAd($this->ad->address(), authHeaders($owner), 'owner-token')->assertOk();

    expect(AdVisit::count())->toBe(0);
});

it('does not count known bots', function () {
    withAuth([])->withHeader('X-Visitor-Token', 'bot-token')->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')
        ->getJson('/api/v1/ads/'.$this->ad->address())
        ->assertOk();

    expect(AdVisit::count())->toBe(0);
});

it('counts nothing for an anonymous visit with no browser token', function () {
    openAd($this->ad->address())->assertOk();

    expect(AdVisit::count())->toBe(0);
});

it('splits the contact numbers by channel and counts reveals by people', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    foreach ([$first, $first, $second] as $user) {
        AdContactEvent::create(['ad_id' => $this->ad->getKey(), 'user_id' => $user->getKey(), 'type' => AdContactEvent::TYPE_REVEAL]);
    }

    AdContactEvent::create(['ad_id' => $this->ad->getKey(), 'user_id' => $first->getKey(), 'type' => AdContactEvent::TYPE_WHATSAPP]);
    AdContactEvent::create(['ad_id' => $this->ad->getKey(), 'user_id' => $first->getKey(), 'type' => AdContactEvent::TYPE_WHATSAPP]);
    AdContactEvent::create(['ad_id' => $this->ad->getKey(), 'user_id' => $second->getKey(), 'type' => AdContactEvent::TYPE_CALL]);

    openAd($this->ad->address(), [], 'visitor-1')->assertOk();

    $stats = app(AdStatsService::class)->for($this->ad->refresh());

    expect($stats['visitors'])->toBe(1)
        ->and($stats['contact_reveals'])->toBe(2)
        ->and($stats['whatsapp_clicks'])->toBe(2)
        ->and($stats['call_clicks'])->toBe(1);
});
