<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E3-04: editing an ad
|--------------------------------------------------------------------------
|
| An edit never overwrites what visitors read. It waits as a new version while
| the approved one keeps serving the ad, and only an approval puts the new
| words in front of buyers.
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

it('keeps the approved version live while an edit waits', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")->assertOk();

    withAuth($this->ownerHeaders)
        ->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category, [
            'title' => ['ar' => 'شقة للإيجار - جديدة'],
        ]))
        ->assertOk()
        ->assertJsonPath('data.has_pending_edit', true)
        ->assertJsonPath('data.status', 'live');

    $public = withAuth([])->getJson('/api/v1/ads/'.$this->ad->refresh()->address())->assertOk();

    expect($public->json('data.title.ar'))->toBe('شقة للإيجار')
        ->and($this->ad->contents()->count())->toBe(2);
});

it('publishes the edit once the admin approves it', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")->assertOk();

    withAuth($this->ownerHeaders)->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category, [
        'title' => ['ar' => 'شقة للإيجار - جديدة'],
    ]))->assertOk();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")->assertOk();

    $public = withAuth([])->getJson('/api/v1/ads/'.$this->ad->refresh()->address())->assertOk();

    expect($public->json('data.title.ar'))->toBe('شقة للإيجار - جديدة')
        ->and($this->ad->contents()->count())->toBe(2)
        ->and($this->ad->pendingContent)->toBeNull();
});

it('keeps the live version when the admin rejects the edit', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")->assertOk();

    withAuth($this->ownerHeaders)->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category, [
        'title' => ['ar' => 'عنوان مخالف'],
    ]))->assertOk();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reject", ['reason' => 'العنوان مخالف'])
        ->assertOk();

    $this->ad->refresh();

    expect($this->ad->status->value)->toBe('live')
        ->and($this->ad->rejection_reason)->toBe('العنوان مخالف');

    $public = withAuth([])->getJson('/api/v1/ads/'.$this->ad->address())->assertOk();

    expect($public->json('data.title.ar'))->toBe('شقة للإيجار');

    $mine = withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads')->assertOk();

    expect($mine->json('data.0.rejection_reason'))->toBe('العنوان مخالف')
        ->and($mine->json('data.0.has_pending_edit'))->toBeFalse();
});

it('replaces a waiting edit instead of stacking a second one', function () {
    withAuth($this->ownerHeaders)->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category, [
        'title' => ['ar' => 'المحاولة الأولى'],
    ]))->assertOk();

    withAuth($this->ownerHeaders)->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category, [
        'title' => ['ar' => 'المحاولة الثانية'],
    ]))->assertOk();

    $ad = $this->ad->refresh();

    expect($ad->contents()->count())->toBe(1)
        ->and($ad->pendingContent->title['ar'])->toBe('المحاولة الثانية')
        ->and($ad->contents()->first()->status)->toBe(AdContentStatus::Pending);
});

it('sends a rejected ad back to review with the place it returned', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/reject", ['reason' => 'الصور غير واضحة'])
        ->assertOk();

    $remaining = withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads/allowance')->json('data.remaining');

    expect($remaining)->toBe(5);

    withAuth($this->ownerHeaders)
        ->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category, [
            'title' => ['ar' => 'شقة للإيجار بعد التعديل'],
        ]))
        ->assertOk()
        ->assertJsonPath('data.status', 'pending');

    expect(withAuth($this->ownerHeaders)->getJson('/api/v1/my/ads/allowance')->json('data.remaining'))->toBe(4);
});

it('refuses an edit on a suspended ad', function () {
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/approve")->assertOk();
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$this->ad->getKey()}/suspend", ['reason' => 'شكوى'])->assertOk();

    withAuth($this->ownerHeaders)
        ->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category))
        ->assertStatus(422);
});

it('refuses an edit by someone who does not own the ad', function () {
    $other = User::factory()->create();

    withAuth(authHeaders($other))
        ->patchJson("/api/v1/my/ads/{$this->ad->getKey()}", adPayload($this->category))
        ->assertForbidden();
});

it('returns the saved values keyed by field id so the edit form can fill itself', function () {
    $detail = withAuth($this->ownerHeaders)->getJson("/api/v1/my/ads/{$this->ad->getKey()}")->assertOk();

    $values = $detail->json('data.values');
    $fieldIds = $this->ad->refresh()->pendingContent->values()->pluck('category_field_id')->map(fn ($id) => (string) $id)->all();

    expect($values)->toBeArray()
        ->and(array_keys($values))->toEqualCanonicalizing($fieldIds)
        ->and(array_is_list($values))->toBeFalse();
});
