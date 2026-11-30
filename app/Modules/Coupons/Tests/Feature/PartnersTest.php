<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Models\Partner;

/*
|--------------------------------------------------------------------------
| E6-01: partners
|--------------------------------------------------------------------------
|
| The businesses behind the deals: added, edited and hidden by the Admin, each
| one listed with its batches and what its codes are doing.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = couponAdmin();
    $this->headers = authHeaders($this->admin);
});

it('adds a partner with an Arabic name', function () {
    withAuth($this->headers)
        ->postJson('/api/v1/admin/partners', ['name' => ['ar' => 'كنتاكي', 'en' => 'KFC']])
        ->assertCreated()
        ->assertJsonPath('data.name.ar', 'كنتاكي')
        ->assertJsonPath('data.slug', 'kfc')
        ->assertJsonPath('data.is_active', true);

    $this->assertDatabaseHas('audit_logs', ['action' => 'partner.created']);
});

it('refuses a partner without an Arabic name', function () {
    withAuth($this->headers)
        ->postJson('/api/v1/admin/partners', ['name' => ['en' => 'KFC']])
        ->assertStatus(422)
        ->assertJsonValidationErrors('name.ar');
});

it('edits a partner and hides it', function () {
    $partner = couponPartner();

    withAuth($this->headers)
        ->patchJson("/api/v1/admin/partners/{$partner->getKey()}", ['name' => ['ar' => 'كنتاكي مصر'], 'is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.name.ar', 'كنتاكي مصر')
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseHas('audit_logs', ['action' => 'partner.updated']);
});

it('shows each partner its batches and coupon counts', function () {
    $partner = couponPartner();
    couponBatch($partner, ['quantity' => 10]);
    couponBatch($partner, ['quantity' => 5, 'prefix' => 'KFC', 'name' => ['ar' => 'عرض تاني']]);

    withAuth($this->headers)
        ->getJson('/api/v1/admin/partners')
        ->assertOk()
        ->assertJsonPath('data.0.batches_count', 2)
        ->assertJsonPath('data.0.coupons.total', 15)
        ->assertJsonPath('data.0.coupons.unused', 15);
});

it('refuses the partner screen without the coupons permission', function () {
    $plain = User::factory()->create();
    $headers = authHeaders($plain);

    withAuth($headers)->getJson('/api/v1/admin/partners')->assertForbidden();
    withAuth($headers)->postJson('/api/v1/admin/partners', ['name' => ['ar' => 'كنتاكي']])->assertForbidden();

    expect(Partner::query()->count())->toBe(0);
});
