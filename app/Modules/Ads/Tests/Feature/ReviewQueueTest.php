<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-02: review queue
|--------------------------------------------------------------------------
|
| The Admin sees what waits for review, approves to publish, rejects with a
| reason the owner reads. Both are audited, both notify the owner, and a
| rejected ad gives its free place back.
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
});

it('lists the ads waiting for review', function () {
    $response = withAuth($this->adminHeaders)->getJson('/api/v1/admin/ads')->assertOk();

    expect(collect($response->json('data'))->pluck('id')->all())->toBe([$this->ad->getKey()]);
});

it('publishes an ad when the admin approves it', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'live');

    $this->getJson('/api/v1/ads')->assertOk()->assertJsonCount(1, 'data');

    $ad = $this->ad->refresh();

    expect($ad->published_at)->not->toBeNull()
        ->and($ad->expires_at)->not->toBeNull()
        ->and($ad->slug)->toBe('شقة-للإيجار');
});

it('rejects an ad with a reason the owner reads', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reject", ['reason' => 'الصور غير واضحة'])
        ->assertOk();

    $ad = $this->ad->refresh();

    expect($ad->status->value)->toBe('rejected')
        ->and($ad->rejection_reason)->toBe('الصور غير واضحة');

    $mine = withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads')->assertOk();

    expect($mine->json('data.0.rejection_reason'))->toBe('الصور غير واضحة');
});

it('gives the free place back when an ad is rejected', function () {
    $before = withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads/allowance')->json('data.remaining');

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reject", ['reason' => 'مخالف'])
        ->assertOk();

    $after = withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads/allowance')->json('data.remaining');

    expect($before)->toBe(4)
        ->and($after)->toBe(5);
});

it('notifies the owner and writes an audit entry on approval', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertOk();

    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $this->owner->getKey(),
        'type' => 'App\\Modules\\Ads\\Notifications\\AdApproved',
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'ad.approved',
        'target_id' => $this->ad->getKey(),
        'actor_id' => $this->admin->getKey(),
    ]);
});

it('refuses review without the ads permission', function () {
    $other = User::factory()->create();

    withAuth(authHeaders($other))
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertForbidden();
});

it('shows a pending edit in the queue next to the live ad', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertOk();

    withAuth($this->ownerHeaders)
        ->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category, [
            'title' => ['ar' => 'شقة للإيجار - جديدة'],
        ]))
        ->assertOk();

    $queue = withAuth($this->adminHeaders)
        ->getJson('/api/v1/admin/ads?pending_edits=1')
        ->assertOk();

    expect(collect($queue->json('data'))->pluck('id')->all())->toBe([$this->ad->getKey()])
        ->and($queue->json('data.0.status'))->toBe('live')
        ->and($queue->json('data.0.pending_edit.title.ar'))->toBe('شقة للإيجار - جديدة');
});

it('refuses to approve when nothing is waiting', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertOk();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertStatus(422);
});

it('keeps an approved ad out of the queue', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertOk();

    withAuth($this->adminHeaders)->getJson('/api/v1/admin/ads')->assertOk()->assertJsonCount(0, 'data');
});

it('lists every ad when the status is all', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")
        ->assertOk();

    $queue = withAuth($this->adminHeaders)->getJson('/api/v1/admin/ads')->assertOk();
    $all = withAuth($this->adminHeaders)->getJson('/api/v1/admin/ads?status=all')->assertOk();

    expect($queue->json('data'))->toBeEmpty()
        ->and(collect($all->json('data'))->pluck('id')->all())->toContain($this->ad->getKey());
});
