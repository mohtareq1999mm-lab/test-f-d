<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Domain\Enums\CouponUsageStatus;
use App\Modules\Coupons\Models\CouponUsage;
use App\Modules\Coupons\Services\CouponReport;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| E6-04: reserve, confirm and release
|--------------------------------------------------------------------------
|
| A use is held while the payment waits, spent when it is approved and given
| back when it is rejected, so a code never goes past its limit.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Notification::fake();

    $this->user = User::factory()->create();
    $this->headers = authHeaders($this->user);

    $this->admin = couponAdmin();
    $this->admin->givePermissionTo('payments.manage');
    $this->adminHeaders = authHeaders($this->admin);

    $this->package = adPackage();
    $this->method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);
});

function requestWithCode(array $headers, Package $package, PaymentMethod $method, string $code): PaymentRequest
{
    withAuth($headers)->post('/api/v1/my/payment-requests', [
        'package_id' => $package->getKey(),
        'payment_method_id' => $method->getKey(),
        'coupon_code' => $code,
        'proof' => UploadedFile::fake()->image('receipt.jpg'),
    ])->assertCreated();

    return PaymentRequest::query()->latest('id')->firstOrFail();
}

it('confirms the use when the payment is approved', function () {
    $batch = couponBatch(couponPartner(), ['uses_per_code' => 1]);
    $code = couponOf($batch)->code;

    $request = requestWithCode($this->headers, $this->package, $this->method, $code);

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/approve")
        ->assertOk();

    $usage = CouponUsage::query()->firstOrFail();

    expect($usage->status)->toBe(CouponUsageStatus::Confirmed)
        ->and($usage->confirmed_at)->not->toBeNull()
        ->and(Subscription::query()->count())->toBe(1)
        ->and(Invoice::query()->count())->toBe(1);

    $counts = app(CouponReport::class)->counts(null, $batch->getKey());

    expect($counts['used'])->toBe(1)
        ->and($counts['reserved'])->toBe(0)
        ->and($counts['unused'])->toBe(9);
});

it('gives the use back when the payment is rejected, and lets the user try again', function () {
    $batch = couponBatch(couponPartner(), ['uses_per_code' => 1]);
    $code = couponOf($batch)->code;

    $request = requestWithCode($this->headers, $this->package, $this->method, $code);

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/reject", ['reason' => 'الصورة مش واضحة'])
        ->assertOk();

    $usage = CouponUsage::query()->firstOrFail();

    expect($usage->status)->toBe(CouponUsageStatus::Released)
        ->and($usage->released_at)->not->toBeNull();

    $counts = app(CouponReport::class)->counts(null, $batch->getKey());

    expect($counts['used'])->toBe(0)
        ->and($counts['reserved'])->toBe(0)
        ->and($counts['unused'])->toBe(10);

    // The same code works again after the rejection.
    $again = requestWithCode($this->headers, $this->package, $this->method, $code);

    expect($again->coupon_code)->toBe($code)
        ->and(CouponUsage::query()->where('status', CouponUsageStatus::Reserved)->count())->toBe(1);
});

it('lets only one person hold the last use of a code', function () {
    $batch = couponBatch(couponPartner(), ['uses_per_code' => 1]);
    $code = couponOf($batch)->code;

    $first = User::factory()->create();
    requestWithCode(authHeaders($first), $this->package, $this->method, $code);

    $second = User::factory()->create();

    withAuth(authHeaders($second))->post('/api/v1/my/payment-requests', [
        'package_id' => $this->package->getKey(),
        'payment_method_id' => $this->method->getKey(),
        'coupon_code' => $code,
        'proof' => UploadedFile::fake()->image('receipt.jpg'),
    ])->assertStatus(422)->assertJsonValidationErrors('coupon_code');

    expect(CouponUsage::query()->count())->toBe(1);
});

it('takes the held use back when the request never gets submitted', function () {
    $batch = couponBatch(couponPartner(), ['uses_per_code' => 1]);
    $code = couponOf($batch)->code;

    // No proof, so the request is refused after the code was checked.
    withAuth($this->headers)->post('/api/v1/my/payment-requests', [
        'package_id' => $this->package->getKey(),
        'payment_method_id' => $this->method->getKey(),
        'coupon_code' => $code,
    ])->assertStatus(422)->assertJsonValidationErrors('proof');

    expect(CouponUsage::query()->count())->toBe(0);

    $counts = app(CouponReport::class)->counts(null, $batch->getKey());

    expect($counts['reserved'])->toBe(0)
        ->and($counts['unused'])->toBe(10);
});
