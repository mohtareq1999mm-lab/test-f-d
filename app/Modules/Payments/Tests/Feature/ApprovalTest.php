<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Services\Coupons\CouponGateway;
use App\Modules\Payments\Services\Coupons\CouponReservation;
use App\Modules\Payments\Services\PaymentRequestService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| E5-04: one approval does everything, or nothing
|--------------------------------------------------------------------------
|
| Subscription, coupon, invoice, notification and audit land together. A
| failure in the middle must leave the account exactly as it was.
|
*/

class StubCoupons implements CouponGateway
{
    public bool $confirmed = false;

    public bool $released = false;

    public function __construct(
        private readonly string $discount = '100.00',
        private readonly bool $failOnConfirm = false,
    ) {}

    public function reserve(string $code, User $user, Package $package, string $price): CouponReservation
    {
        return new CouponReservation($code, $this->discount, 'reservation-1');
    }

    public function attach(CouponReservation $reservation, PaymentRequest $request): void {}

    public function confirm(CouponReservation $reservation): void
    {
        if ($this->failOnConfirm) {
            throw new RuntimeException('coupon confirmation failed');
        }

        $this->confirmed = true;
    }

    public function release(CouponReservation $reservation): void
    {
        $this->released = true;
    }
}

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Notification::fake();

    $this->user = User::factory()->create();
    $this->userHeaders = authHeaders($this->user);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('payments.manage');
    $this->adminHeaders = authHeaders($this->admin);

    $this->package = adPackage();
    $this->method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);
});

it('confirms the coupon and issues the discounted invoice in one approval', function () {
    $coupons = new StubCoupons('100.00');
    $this->app->instance(CouponGateway::class, $coupons);

    withAuth($this->userHeaders)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $this->package->getKey(),
            'payment_method_id' => $this->method->getKey(),
            'coupon_code' => 'SAVE100',
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])
        ->assertCreated()
        ->assertJsonPath('data.price', '500.00')
        ->assertJsonPath('data.discount_amount', '100.00')
        ->assertJsonPath('data.total_amount', '400.00');

    $request = PaymentRequest::query()->firstOrFail();

    expect($request->coupon_reference)->toBe('reservation-1');

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/approve")
        ->assertOk();

    $invoice = Invoice::query()->firstOrFail();

    expect($coupons->confirmed)->toBeTrue()
        ->and((string) $invoice->discount_amount)->toBe('100.00')
        ->and((string) $invoice->total_amount)->toBe('400.00')
        ->and($invoice->coupon_code)->toBe('SAVE100')
        ->and($invoice->hasDiscount())->toBeTrue();
});

it('releases the coupon when the request is rejected', function () {
    $coupons = new StubCoupons('100.00');
    $this->app->instance(CouponGateway::class, $coupons);

    withAuth($this->userHeaders)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $this->package->getKey(),
            'payment_method_id' => $this->method->getKey(),
            'coupon_code' => 'SAVE100',
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])
        ->assertCreated();

    $request = PaymentRequest::query()->firstOrFail();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/reject", ['reason' => 'الصورة مش واضحة'])
        ->assertOk();

    expect($coupons->released)->toBeTrue()
        ->and($coupons->confirmed)->toBeFalse();
});

it('leaves no subscription and no invoice when the middle of the approval fails', function () {
    $coupons = new StubCoupons('100.00', failOnConfirm: true);
    $this->app->instance(CouponGateway::class, $coupons);

    withAuth($this->userHeaders)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $this->package->getKey(),
            'payment_method_id' => $this->method->getKey(),
            'coupon_code' => 'SAVE100',
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])
        ->assertCreated();

    $request = PaymentRequest::query()->firstOrFail();

    expect(fn () => app(PaymentRequestService::class)->approve($request, $this->admin))
        ->toThrow(RuntimeException::class, 'coupon confirmation failed');

    expect(Subscription::query()->count())->toBe(0)
        ->and(Invoice::query()->count())->toBe(0)
        ->and($request->refresh()->status)->toBe(PaymentRequestStatus::Pending)
        ->and($request->invoice_id)->toBeNull()
        ->and($request->subscription_id)->toBeNull();

    $this->assertDatabaseMissing('audit_logs', ['action' => 'payment_request.approved']);
    Notification::assertNothingSent();
});
