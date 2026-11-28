<?php

use App\Enums\SubscriptionSource;
use App\Enums\SubscriptionStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\FieldTypesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;

/*
|--------------------------------------------------------------------------
| E4-01: packages
|--------------------------------------------------------------------------
|
| A package is a counter plus rights: how many ads, for how long, what those
| ads may do, and which restricted categories it unlocks. Stopping its sale
| keeps everyone who already bought it.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('packages.manage');
    $this->adminHeaders = authHeaders($this->admin);
});

function packagePayload(array $overrides = []): array
{
    return array_merge([
        'name' => ['ar' => 'باقة برو', 'en' => 'Pro'],
        'price' => 500,
        'ads_count' => 3,
        'period_days' => 30,
        'home_ads_count' => 1,
        'top_of_category' => true,
        'related_ads' => false,
    ], $overrides);
}

it('creates a package with one slot per ad', function () {
    $response = withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/packages', packagePayload())
        ->assertCreated();

    $package = Package::query()->where('is_free', false)->firstOrFail();

    expect($response->json('data.ads_count'))->toBe(3)
        ->and($package->slots()->count())->toBe(3)
        ->and($package->slots()->orderBy('position')->first()->max_images)->toBe(10)
        ->and($package->is_free)->toBeFalse()
        ->and($package->slug)->toBe('pro');

    $this->assertDatabaseHas('audit_logs', ['action' => 'package.created', 'target_id' => $package->getKey()]);
});

it('refuses a package without an Arabic name', function () {
    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/packages', packagePayload(['name' => ['en' => 'Pro']]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('name.ar');
});

it('accepts a package with no English name', function () {
    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/packages', packagePayload(['name' => ['ar' => 'باقة برو']]))
        ->assertCreated();

    expect(Package::query()->where('is_free', false)->firstOrFail()->name['en'] ?? null)->toBeNull();
});

it('keeps the free package the only price zero one', function () {
    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/packages', packagePayload(['price' => 0, 'ads_count' => 5, 'period_days' => 30]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('price');

    $free = Package::query()->where('is_free', true)->firstOrFail();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$free->getKey()}", ['price' => 0, 'ads_count' => 4])
        ->assertOk();

    expect(Package::query()->where('is_free', true)->count())->toBe(1)
        ->and($free->refresh()->ads_count)->toBe(4);
});

it('adds and removes slots when the ad count changes', function () {
    withAuth($this->adminHeaders)->postJson('/api/v1/admin/packages', packagePayload())->assertCreated();

    $package = Package::query()->where('is_free', false)->firstOrFail();
    $firstSlot = $package->slots()->orderBy('position')->first();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$package->getKey()}", ['ads_count' => 5])
        ->assertOk();

    expect($package->refresh()->slots()->count())->toBe(5)
        ->and($package->slots()->where('position', 1)->first()->getKey())->toBe($firstSlot->getKey());

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$package->getKey()}", ['ads_count' => 2])
        ->assertOk();

    expect($package->refresh()->slots()->count())->toBe(2);
});

it('unlocks the restricted categories the admin picked', function () {
    $cars = Category::create(['name' => ['ar' => 'سيارات'], 'slug' => 'cars', 'is_restricted' => true]);
    $jobs = Category::create(['name' => ['ar' => 'وظائف'], 'slug' => 'jobs', 'is_restricted' => true]);

    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/packages', packagePayload(['category_ids' => [$cars->getKey()]]))
        ->assertCreated();

    $package = Package::query()->where('is_free', false)->firstOrFail();

    expect($package->categories->pluck('id')->all())->toBe([$cars->getKey()]);

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$package->getKey()}", ['category_ids' => [$jobs->getKey()]])
        ->assertOk();

    expect($package->refresh()->categories->pluck('id')->all())->toBe([$jobs->getKey()]);
});

it('stops selling a package without touching its subscribers', function () {
    withAuth($this->adminHeaders)->postJson('/api/v1/admin/packages', packagePayload())->assertCreated();

    $package = Package::query()->where('is_free', false)->firstOrFail();
    $buyer = User::factory()->create();

    $subscription = Subscription::create([
        'user_id' => $buyer->getKey(),
        'package_id' => $package->getKey(),
        'status' => SubscriptionStatus::Active,
        'source' => SubscriptionSource::Payment,
        'approved_at' => now(),
        'starts_at' => now(),
        'ends_at' => now()->addDays(30),
    ]);

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$package->getKey()}", ['is_active' => false])
        ->assertOk();

    expect($package->refresh()->is_active)->toBeFalse()
        ->and($subscription->refresh()->status)->toBe(SubscriptionStatus::Active);

    $onSale = withAuth([])->getJson('/api/v1/packages')->assertOk();

    expect(collect($onSale->json('data'))->pluck('id')->all())->not->toContain($package->getKey());
});

it('lists the packages on sale in order', function () {
    withAuth($this->adminHeaders)->postJson('/api/v1/admin/packages', packagePayload(['name' => ['ar' => 'باقة بيسيك'], 'position' => 2]))->assertCreated();
    withAuth($this->adminHeaders)->postJson('/api/v1/admin/packages', packagePayload(['name' => ['ar' => 'باقة برو'], 'position' => 1]))->assertCreated();

    $response = withAuth([])->getJson('/api/v1/packages')->assertOk();

    $paid = collect($response->json('data'))->where('is_free', false)->values();

    expect($paid->pluck('name.ar')->all())->toBe(['باقة برو', 'باقة بيسيك'])
        ->and($paid->first()['slots'])->toHaveCount(3);
});

it('refuses packages without the packages permission', function () {
    $user = User::factory()->create();

    withAuth(authHeaders($user))
        ->postJson('/api/v1/admin/packages', packagePayload())
        ->assertForbidden();
});
