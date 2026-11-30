<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E6-06: full-discount coupons
|--------------------------------------------------------------------------
|
| A hundred percent code buys a package with no payment and no proof, and the
| invoice shows the full discount with a total of zero.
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

it('takes a request with no proof when the coupon pays for everything', function () {
    $batch = couponBatch(couponPartner(), ['discount_type' => 'percent', 'discount_value' => 100]);
    $code = couponOf($batch)->code;

    withAuth($this->headers)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $this->package->getKey(),
            'payment_method_id' => $this->method->getKey(),
            'coupon_code' => $code,
        ])
        ->assertCreated()
        ->assertJsonPath('data.price', '500.00')
        ->assertJsonPath('data.discount_amount', '500.00')
        ->assertJsonPath('data.total_amount', '0.00')
        ->assertJsonPath('data.proof', null);

    $this->assertDatabaseCount('payment_requests', 1);
});

it('approves a zero request into a subscription and a zero invoice', function () {
    Storage::fake('local');

    $batch = couponBatch(couponPartner(), ['discount_type' => 'fixed', 'discount_value' => 500]);
    $code = couponOf($batch)->code;

    withAuth($this->headers)->post('/api/v1/my/payment-requests', [
        'package_id' => $this->package->getKey(),
        'payment_method_id' => $this->method->getKey(),
        'coupon_code' => $code,
    ])->assertCreated();

    $request = PaymentRequest::query()->firstOrFail();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/approve")
        ->assertOk();

    $invoice = Invoice::query()->firstOrFail();

    expect((string) $invoice->discount_amount)->toBe('500.00')
        ->and((string) $invoice->total_amount)->toBe('0.00')
        ->and($invoice->hasDiscount())->toBeTrue()
        ->and(Subscription::query()->count())->toBe(1)
        ->and($invoice->getMedia(Invoice::COLLECTION_PDF)->count())->toBe(1);
});
