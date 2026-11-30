<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Placement\Models\AdQueueEntry;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E8-02: the Admin controls the queue
|--------------------------------------------------------------------------
|
| The Admin sees a category's paid ads in their order, moves an ad, changes how
| long each ad holds the first place, and pins an ad above the rotation. Every
| change lands in the audit log.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
    $this->placementAdmin = placementAdmin();
    $this->placementHeaders = authHeaders($this->placementAdmin);

    $this->first = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]), ['title' => ['ar' => 'أول']]);
    $this->second = paidLiveAd($this->adminHeaders, $this->category, null, adPackage(['top_of_category' => true]), ['title' => ['ar' => 'تاني']]);

    $this->artisan('queue:sync')->assertSuccessful();
});

function adminQueue(array $headers, $category): array
{
    $response = withAuth($headers)->getJson("/api/v1/admin/categories/{$category->getKey()}/queue");

    $response->assertOk();

    return $response->json('data');
}

it('lists the category paid ads in their order', function () {
    $queue = adminQueue($this->placementHeaders, $this->category);

    // The newest paid ad entered first, so it holds the first place.
    expect(collect($queue)->pluck('ad.id')->all())->toBe([$this->second->getKey(), $this->first->getKey()])
        ->and($queue[0]['position'])->toBe(1)
        ->and($queue[0]['ad']['title']['ar'])->toBe('تاني');
});

it('moves an ad and audits the change', function () {
    $entry = AdQueueEntry::query()->where('ad_id', $this->second->getKey())->firstOrFail();

    withAuth($this->placementHeaders)->patchJson("/api/v1/admin/queue/{$entry->getKey()}", ['position' => 1])
        ->assertOk()
        ->assertJsonPath('data.position', 1);

    expect(AdQueueEntry::query()->ordered()->pluck('ad_id')->all())
        ->toBe([$this->second->getKey(), $this->first->getKey()])
        ->and($entry->refresh()->arranged)->toBeTrue();

    $this->assertDatabaseHas('audit_logs', ['action' => 'queue.reordered']);
});

it('sets how long an ad holds the first place', function () {
    // The head of the queue: the ad whose hours the Admin is setting.
    $entry = AdQueueEntry::query()->where('ad_id', $this->second->getKey())->firstOrFail();

    withAuth($this->placementHeaders)->patchJson("/api/v1/admin/queue/{$entry->getKey()}", ['hold_hours' => 6])
        ->assertOk()
        ->assertJsonPath('data.hold_hours', 6);

    $this->assertDatabaseHas('audit_logs', ['action' => 'queue.hold_changed']);

    // Six hours later the ad has had its turn.
    $this->artisan('queue:rotate')->assertSuccessful();
    $this->travel(7)->hours();
    $this->artisan('queue:rotate')->assertSuccessful();

    expect(AdQueueEntry::query()->ordered()->pluck('ad_id')->first())->toBe($this->first->getKey());
});

it('pins an ad above the rotation and audits it', function () {
    withAuth($this->placementHeaders)->patchJson("/api/v1/admin/ads/{$this->first->getKey()}/pin", ['pinned' => true])
        ->assertOk()
        ->assertJsonPath('data.is_pinned', true);

    $this->assertDatabaseHas('audit_logs', ['action' => 'ad.pinned']);

    $page = withAuth([])->getJson('/api/v1/ads?category_id='.$this->category->getKey());

    $page->assertOk();

    expect(collect($page->json('data'))->pluck('id')->first())->toBe($this->first->getKey());

    withAuth($this->placementHeaders)->patchJson("/api/v1/admin/ads/{$this->first->getKey()}/pin", ['pinned' => false])->assertOk();

    $this->assertDatabaseHas('audit_logs', ['action' => 'ad.unpinned']);
});

it('refuses an admin without the placement permission', function () {
    withAuth($this->adminHeaders)->getJson("/api/v1/admin/categories/{$this->category->getKey()}/queue")
        ->assertForbidden();
});
