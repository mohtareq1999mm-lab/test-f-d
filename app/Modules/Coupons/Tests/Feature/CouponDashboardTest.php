<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Packages\Models\Package;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| E6-05: coupon dashboard
|--------------------------------------------------------------------------
|
| What the Admin reports to a partner: the codes by partner, batch and state,
| the counts of unused, reserved, used and expired, and who spent a code.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Notification::fake();

    $this->admin = couponAdmin();
    $this->admin->givePermissionTo('payments.manage');
    $this->adminHeaders = authHeaders($this->admin);

    $this->package = adPackage();
    $this->method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);
});

function usedCode(User $user, array $adminHeaders, Package $package, PaymentMethod $method, string $code): PaymentRequest
{
    withAuth(authHeaders($user))->post('/api/v1/my/payment-requests', [
        'package_id' => $package->getKey(),
        'payment_method_id' => $method->getKey(),
        'coupon_code' => $code,
        'proof' => UploadedFile::fake()->image('receipt.jpg'),
    ])->assertCreated();

    $request = PaymentRequest::query()->latest('id')->firstOrFail();

    withAuth($adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/approve")
        ->assertOk();

    return $request->refresh();
}

function reservedCode(User $user, Package $package, PaymentMethod $method, string $code): PaymentRequest
{
    withAuth(authHeaders($user))->post('/api/v1/my/payment-requests', [
        'package_id' => $package->getKey(),
        'payment_method_id' => $method->getKey(),
        'coupon_code' => $code,
        'proof' => UploadedFile::fake()->image('receipt.jpg'),
    ])->assertCreated();

    return PaymentRequest::query()->latest('id')->firstOrFail();
}

it('counts unused, reserved, used and expired codes', function () {
    $partner = couponPartner();
    $batch = couponBatch($partner, ['quantity' => 10, 'uses_per_code' => 1]);

    usedCode(User::factory()->create(), $this->adminHeaders, $this->package, $this->method, couponOf($batch, 0)->code);
    reservedCode(User::factory()->create(), $this->package, $this->method, couponOf($batch, 1)->code);

    $dead = couponBatch($partner, [
        'quantity' => 4,
        'starts_at' => now()->subMonths(2)->toDateString(),
        'ends_at' => now()->subDay()->toDateString(),
    ]);

    withAuth($this->adminHeaders)
        ->getJson("/api/v1/admin/coupons?partner_id={$partner->getKey()}")
        ->assertOk()
        ->assertJsonPath('meta.counts.total', 14)
        ->assertJsonPath('meta.counts.used', 1)
        ->assertJsonPath('meta.counts.reserved', 1)
        ->assertJsonPath('meta.counts.unused', 8)
        ->assertJsonPath('meta.counts.expired', 4);

    expect($dead->coupons()->count())->toBe(4);
});

it('filters the codes by batch and by state', function () {
    $partner = couponPartner();
    $batch = couponBatch($partner, ['quantity' => 5, 'uses_per_code' => 1]);
    $other = couponBatch($partner, ['quantity' => 3, 'prefix' => 'KFC', 'name' => ['ar' => 'عرض تاني']]);

    usedCode(User::factory()->create(), $this->adminHeaders, $this->package, $this->method, couponOf($batch, 0)->code);

    withAuth($this->adminHeaders)
        ->getJson("/api/v1/admin/coupons?batch_id={$batch->getKey()}&status=used")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', couponOf($batch, 0)->code)
        ->assertJsonPath('data.0.state', 'used');

    withAuth($this->adminHeaders)
        ->getJson("/api/v1/admin/coupons?batch_id={$other->getKey()}&status=unused")
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('opens a code and shows who used it and when', function () {
    $partner = couponPartner();
    $batch = couponBatch($partner, ['quantity' => 2]);
    $user = User::factory()->create(['name' => 'محمد طارق']);

    usedCode($user, $this->adminHeaders, $this->package, $this->method, couponOf($batch, 0)->code);

    $coupon = couponOf($batch, 0);

    withAuth($this->adminHeaders)
        ->getJson("/api/v1/admin/coupons/{$coupon->getKey()}")
        ->assertOk()
        ->assertJsonPath('data.code', $coupon->code)
        ->assertJsonPath('data.state', 'used')
        ->assertJsonPath('data.usages.0.user.name', 'محمد طارق')
        ->assertJsonPath('data.usages.0.status', 'confirmed');

    expect(Coupon::query()->count())->toBe(2);
});

it('refuses the dashboard without the coupons permission', function () {
    $plain = User::factory()->create();
    $headers = authHeaders($plain);

    withAuth($headers)->getJson('/api/v1/admin/coupons')->assertForbidden();
    withAuth($headers)->getJson('/api/v1/admin/coupon-batches')->assertForbidden();
});
