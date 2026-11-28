<?php

use App\Models\Ad;
use App\Models\Package;
use App\Models\User;
use App\Services\Ads\FreeAllowance;
use Database\Seeders\FieldTypesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| The free allowance is a package with a price of zero
|--------------------------------------------------------------------------
|
| One row the Admin edits like any other package, so the platform has a single
| place that says how many free ads exist and how long each one runs.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('packages.manage');
    $this->adminHeaders = authHeaders($this->admin);
});

it('ships with one free package carrying the allowance numbers', function () {
    $free = Package::query()->free()->firstOrFail();

    expect(Package::query()->free()->count())->toBe(1)
        ->and($free->price)->toBe('0.00')
        ->and($free->ads_count)->toBe(5)
        ->and($free->period_days)->toBe(30)
        ->and($free->slots()->count())->toBe(5);
});

it('builds a free ad on the free package slot limits', function () {
    $free = Package::query()->free()->firstOrFail();

    $free->slots()->where('position', 1)->update(['max_images' => 1]);

    $payload = adPayload($this->category);
    $payload['images'] = [
        UploadedFile::fake()->create('a.jpg', 50, 'image/jpeg'),
        UploadedFile::fake()->create('b.jpg', 50, 'image/jpeg'),
    ];

    withAuth(authHeaders(User::factory()->create()))
        ->post('/api/v1/my/ads', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('images');

    $owner = User::factory()->create();
    $ok = adPayload($this->category);
    $ok['images'] = [UploadedFile::fake()->create('a.jpg', 50, 'image/jpeg')];

    withAuth(authHeaders($owner))->post('/api/v1/my/ads', $ok)->assertCreated();

    expect(Ad::query()->latest('id')->firstOrFail()->package_slot_id)
        ->toBe($free->slots()->where('position', 1)->value('id'));
});

it('reads the allowance from the free package', function () {
    $allowance = app(FreeAllowance::class);

    expect($allowance->quota())->toBe(5)
        ->and($allowance->durationDays())->toBe(30);
});

it('lets the admin change the free numbers from the package screen', function () {
    $free = Package::query()->free()->firstOrFail();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$free->getKey()}", ['ads_count' => 2, 'period_days' => 10])
        ->assertOk();

    $allowance = app(FreeAllowance::class);

    expect($allowance->quota())->toBe(2)
        ->and($allowance->durationDays())->toBe(10)
        ->and($free->refresh()->slots()->count())->toBe(2);
});

it('refuses a free ad beyond the new free numbers', function () {
    $free = Package::query()->free()->firstOrFail();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$free->getKey()}", ['ads_count' => 2])
        ->assertOk();

    $user = User::factory()->create();
    $headers = authHeaders($user);

    submitAd($headers, $this->category);
    submitAd($headers, $this->category);

    withAuth($headers)
        ->postJson('/api/v1/my/ads', adPayload($this->category))
        ->assertStatus(422)
        ->assertJsonValidationErrors('funding');
});

it('keeps the free package at a price of zero', function () {
    $free = Package::query()->free()->firstOrFail();

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/packages/{$free->getKey()}", ['price' => 100])
        ->assertStatus(422)
        ->assertJsonValidationErrors('price');

    expect($free->refresh()->is_free)->toBeTrue();
});

it('shows the free package in the admin list', function () {
    $response = withAuth($this->adminHeaders)->getJson('/api/v1/admin/packages')->assertOk();

    expect(collect($response->json('data'))->firstWhere('is_free', true))->not->toBeNull();
});
