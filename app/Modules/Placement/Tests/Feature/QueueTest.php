<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Services\SubscriptionService;
use App\Modules\Placement\Models\AdQueueEntry;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-01: the category-top queue
|--------------------------------------------------------------------------
|
| A paid ad whose package allows the top of the category waits its turn in the
| category's queue. The ad at the head holds the first place for the hours set
| for it, then goes to the end and the next one takes over.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
    $this->placementHeaders = authHeaders(placementAdmin());
});

function queueOrder(): array
{
    return AdQueueEntry::query()->ordered()->pluck('ad_id')->all();
}

it('puts a paid ad whose package allows the top into its category queue', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);

    $this->artisan('queue:sync')->assertSuccessful();

    expect(queueOrder())->toBe([$ad->getKey()])
        ->and($ad->refresh()->queue_rank)->toBe(1);
});

it('keeps a free ad and a package without the right out of the queue', function () {
    liveSearchAd($this->adminHeaders, $this->category);
    paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => false]));

    $this->artisan('queue:sync')->assertSuccessful();

    expect(AdQueueEntry::query()->count())->toBe(0);
});

it('rotates after the hours the ad holds the first place', function () {
    $first = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]), ['title' => ['ar' => 'أول']]);
    $second = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]), ['title' => ['ar' => 'تاني']]);

    $this->artisan('queue:sync')->assertSuccessful();

    // The newest ad entered first, and its turn starts on the first rotation.
    expect(queueOrder())->toBe([$second->getKey(), $first->getKey()]);

    $this->artisan('queue:rotate')->assertSuccessful();
    expect(AdQueueEntry::query()->where('ad_id', $second->getKey())->value('holds_until'))->not->toBeNull();

    // The setting says twenty-four hours; a little later nothing has changed.
    $this->travel(23)->hours();
    $this->artisan('queue:rotate')->assertSuccessful();
    expect(queueOrder())->toBe([$second->getKey(), $first->getKey()]);

    $this->travel(2)->hours();
    $this->artisan('queue:rotate')->assertSuccessful();

    expect(queueOrder())->toBe([$first->getKey(), $second->getKey()])
        ->and($first->refresh()->queue_rank)->toBe(1)
        ->and($second->refresh()->queue_rank)->toBe(2);
});

it('does nothing when the rotation runs twice', function () {
    $first = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]));
    $second = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]));

    $this->artisan('queue:sync')->assertSuccessful();
    $this->artisan('queue:rotate')->assertSuccessful();

    $this->travel(25)->hours();

    $this->artisan('queue:rotate')->assertSuccessful();
    $after = queueOrder();

    $this->artisan('queue:rotate')->assertSuccessful();

    expect(queueOrder())->toBe($after)
        ->and($after)->toBe([$first->getKey(), $second->getKey()]);
});

it('lets a new paid ad in first among the automatic ads, right after the arranged ones', function () {
    $first = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]));
    $second = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]));

    $this->artisan('queue:sync')->assertSuccessful();

    // The Admin arranged the second ad at the top.
    $entry = AdQueueEntry::query()->where('ad_id', $second->getKey())->firstOrFail();
    withAuth($this->placementHeaders)->patchJson("/api/v1/admin/queue/{$entry->getKey()}", ['position' => 1])->assertOk();

    $newcomer = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]));

    $this->artisan('queue:sync')->assertSuccessful();

    expect(queueOrder())->toBe([$second->getKey(), $newcomer->getKey(), $first->getKey()]);
});

it('takes the ads out when the subscription ends', function () {
    $owner = User::factory()->create();
    $subscription = adSubscription($owner, adPackage(['top_of_category' => true]));
    $ad = submitAd(authHeaders($owner), $this->category, ['funding' => 'package']);
    app(SubscriptionService::class)->start($subscription->refresh());
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $this->artisan('queue:sync')->assertSuccessful();
    expect(queueOrder())->toBe([$ad->getKey()]);

    app(SubscriptionService::class)->end($subscription->refresh());
    $this->artisan('queue:sync')->assertSuccessful();

    expect(queueOrder())->toBe([])
        ->and($ad->refresh()->queue_rank)->toBeNull()
        ->and($subscription->refresh()->status)->toBe(SubscriptionStatus::Ended);
});
