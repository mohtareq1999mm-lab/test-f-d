<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Models\Partner;

/*
|--------------------------------------------------------------------------
| E6-02: create a coupon batch
|--------------------------------------------------------------------------
|
| One deal, many codes: the prefix, the digits, the discount, the dates, the
| limits and the packages, and every code written at creation.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = couponAdmin();
    $this->headers = authHeaders($this->admin);
    $this->partner = couponPartner();
});

function batchPayload(Partner $partner, array $overrides = []): array
{
    return array_merge([
        'partner_id' => $partner->getKey(),
        'name' => ['ar' => 'عرض نوفمبر', 'en' => 'November deal'],
        'quantity' => 1000,
        'prefix' => 'KFC',
        'digits' => 6,
        'discount_type' => 'percent',
        'discount_value' => 15,
        'starts_at' => '2026-11-01',
        'ends_at' => '2026-12-31',
        'total_uses' => 500,
        'uses_per_code' => 2,
        'uses_per_user' => 1,
    ], $overrides);
}

it('generates a thousand unique codes with the prefix and the digits asked for', function () {
    withAuth($this->headers)
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner))
        ->assertCreated()
        ->assertJsonPath('data.quantity', 1000)
        ->assertJsonPath('data.codes.total', 1000)
        ->assertJsonPath('data.codes.unused', 1000);

    $codes = Coupon::query()->pluck('code');

    expect($codes)->toHaveCount(1000)
        ->and($codes->unique())->toHaveCount(1000);

    $codes->each(function (string $code) {
        expect($code)->toMatch('/^KFC\d{6}$/');
    });

    $this->assertDatabaseHas('audit_logs', ['action' => 'coupon_batch.created']);
});

it('saves the limits and the packages the codes apply to', function () {
    $package = adPackage();
    $other = adPackage(['name' => ['ar' => 'باقة تانية']]);

    withAuth($this->headers)
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner, ['package_ids' => [$package->getKey()]]))
        ->assertCreated()
        ->assertJsonPath('data.total_uses', 500)
        ->assertJsonPath('data.uses_per_code', 2)
        ->assertJsonPath('data.uses_per_user', 1)
        ->assertJsonPath('data.packages.0.id', $package->getKey());

    $batch = CouponBatch::query()->firstOrFail();

    expect($batch->appliesTo($package))->toBeTrue()
        ->and($batch->appliesTo($other))->toBeFalse();
});

it('applies a batch with no packages to every package', function () {
    $package = adPackage();

    withAuth($this->headers)
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner, ['quantity' => 5]))
        ->assertCreated();

    expect(CouponBatch::query()->firstOrFail()->appliesTo($package))->toBeTrue();
});

it('refuses a prefix that is not three letters and fewer than six digits', function () {
    withAuth($this->headers)
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner, ['prefix' => 'KF']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('prefix');

    withAuth($this->headers)
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner, ['digits' => 4]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('digits');
});

it('refuses a percentage over a hundred and dates that run backwards', function () {
    withAuth($this->headers)
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner, ['discount_value' => 120]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('discount_value');

    withAuth($this->headers)
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner, ['starts_at' => '2026-12-31', 'ends_at' => '2026-11-01']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('ends_at');
});

it('refuses the batch screen without the coupons permission', function () {
    $plain = User::factory()->create();

    withAuth(authHeaders($plain))
        ->postJson('/api/v1/admin/coupon-batches', batchPayload($this->partner))
        ->assertForbidden();

    expect(Coupon::query()->count())->toBe(0);
});
