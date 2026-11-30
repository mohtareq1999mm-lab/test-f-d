<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-08, E3-09, E3-10: the Admin's hand
|--------------------------------------------------------------------------
|
| Suspending an ad takes it off the platform until the Admin puts it back, the
| owner is told and cannot undo it. Moving an ad to the right category keeps
| the answers it already has, and shows only the ones its new category asks.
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

it('takes a suspended ad off the platform', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى من المشترين'])
        ->assertOk();

    withAuth([])->getJson('/api/v1/ads')->assertOk()->assertJsonCount(0, 'data');

    $mine = withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads')->assertOk();

    expect($mine->json('data.0.status'))->toBe('suspended')
        ->and($mine->json('data.0.suspension_reason'))->toBe('شكوى من المشترين');
});

it('tells the owner the ad was suspended', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى'])
        ->assertOk();

    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $this->owner->getKey(),
        'type' => 'App\\Modules\\Ads\\Notifications\\AdSuspended',
    ]);
});

it('brings a suspended ad back', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى'])->assertOk();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reinstate")
        ->assertOk()
        ->assertJsonPath('data.status', 'live');

    withAuth([])->getJson('/api/v1/ads')->assertOk()->assertJsonCount(1, 'data');
});

it('brings an ad back as expired when its time passed while suspended', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى'])->assertOk();

    $this->travel(31)->days();

    withAuth(authHeaders($this->admin))
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reinstate")
        ->assertOk()
        ->assertJsonPath('data.status', 'expired');
});

it('refuses an owner who tries to reinstate an ad', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى'])->assertOk();

    withAuth($this->ownerHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reinstate")
        ->assertForbidden();

    expect($this->ad->refresh()->status->value)->toBe('suspended');
});

it('moves an ad to another category and shows only the new category\'s answers', function () {
    $target = adCategory('bikes');

    $before = $this->ad->approvedContent->values()->count();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/ads/{$this->ad->getKey()}/category", ['category_id' => $target->getKey()])
        ->assertOk();

    $this->ad->refresh();

    $public = withAuth([])->getJson('/api/v1/ads/'.$this->ad->address())->assertOk();

    expect($this->ad->category_id)->toBe($target->getKey())
        ->and($this->ad->approvedContent->values()->count())->toBe($before)
        ->and($public->json('data.category.id'))->toBe($target->getKey())
        ->and(collect($public->json('data.fields'))->pluck('key')->all())->not->toContain('model');
});

it('tells the owner the category changed', function () {
    $target = adCategory('bikes');

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/ads/{$this->ad->getKey()}/category", ['category_id' => $target->getKey()])
        ->assertOk();

    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $this->owner->getKey(),
        'type' => 'App\\Modules\\Ads\\Notifications\\AdCategoryMoved',
    ]);
});

it('writes every moderation step to the audit log', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى'])->assertOk();
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reinstate")->assertOk();

    $this->assertDatabaseHas('audit_logs', ['action' => 'ad.suspended', 'target_id' => $this->ad->getKey()]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'ad.reinstated', 'target_id' => $this->ad->getKey()]);
});

it('refuses moderation without the ads permission', function () {
    $other = User::factory()->create();

    withAuth(authHeaders($other))
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى'])
        ->assertForbidden();
});
