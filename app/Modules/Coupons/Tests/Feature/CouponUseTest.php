<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Domain\Enums\CouponUsageStatus;
use App\Modules\Coupons\Models\CouponUsage;
use App\Modules\Packages\Models\Package;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Http\UploadedFile;

/*
|--------------------------------------------------------------------------
| E6-03: use a coupon on a purchase
|--------------------------------------------------------------------------
|
| The code is checked against its dates, its packages, its uses and this user
| before a price is quoted, and a wrong code is remembered so nobody can sit
| and guess codes all night.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->user = User::factory()->create();
    $this->headers = authHeaders($this->user);

    $this->package = adPackage();
    $this->method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);
});

function previewCode(array $headers, Package $package, string $code)
{
    return withAuth($headers)->postJson('/api/v1/my/coupons/preview', [
        'package_id' => $package->getKey(),
        'coupon_code' => $code,
    ]);
}

function buyWithCode(array $headers, Package $package, PaymentMethod $method, ?string $code, bool $withProof = true)
{
    $payload = [
        'package_id' => $package->getKey(),
        'payment_method_id' => $method->getKey(),
    ];

    if ($code !== null) {
        $payload['coupon_code'] = $code;
    }

    if ($withProof) {
        $payload['proof'] = UploadedFile::fake()->image('receipt.jpg');
    }

    return withAuth($headers)->post('/api/v1/my/payment-requests', $payload);
}

it('quotes the price with the discount of a percentage code', function () {
    $batch = couponBatch(couponPartner(), ['discount_type' => 'percent', 'discount_value' => 10]);
    $code = couponOf($batch)->code;

    previewCode($this->headers, $this->package, $code)
        ->assertOk()
        ->assertJsonPath('data.price', '500.00')
        ->assertJsonPath('data.discount', '50.00')
        ->assertJsonPath('data.total', '450.00');
});

it('never discounts more than the price', function () {
    $batch = couponBatch(couponPartner(), ['discount_type' => 'fixed', 'discount_value' => 900]);
    $code = couponOf($batch)->code;

    previewCode($this->headers, $this->package, $code)
        ->assertOk()
        ->assertJsonPath('data.discount', '500.00')
        ->assertJsonPath('data.total', '0.00');
});

it('refuses an unknown code, an expired one and one that has not started', function () {
    previewCode($this->headers, $this->package, 'NOPE123456')
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');

    $expired = couponBatch(couponPartner(), [
        'starts_at' => now()->subMonths(2)->toDateString(),
        'ends_at' => now()->subDay()->toDateString(),
    ]);

    previewCode($this->headers, $this->package, couponOf($expired)->code)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');

    $later = couponBatch(couponPartner(), [
        'starts_at' => now()->addDays(3)->toDateString(),
        'ends_at' => now()->addMonth()->toDateString(),
    ]);

    previewCode($this->headers, $this->package, couponOf($later)->code)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');
});

it('refuses a code that does not cover the package and one whose partner is hidden', function () {
    $other = adPackage(['name' => ['ar' => 'باقة تانية']]);
    $batch = couponBatch(couponPartner(), ['package_ids' => [$other->getKey()]]);

    previewCode($this->headers, $this->package, couponOf($batch)->code)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');

    $partner = couponPartner(['name' => ['ar' => 'شريك مخفي']]);
    $hidden = couponBatch($partner);
    $partner->forceFill(['is_active' => false])->save();

    previewCode($this->headers, $this->package, couponOf($hidden)->code)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');
});

it('refuses a code once its uses are gone and refuses the same user twice', function () {
    $batch = couponBatch(couponPartner(), ['uses_per_code' => 1, 'uses_per_user' => 1]);
    $code = couponOf($batch)->code;

    $other = User::factory()->create();

    previewCode(authHeaders($other), $this->package, $code)->assertOk();

    buyWithCode($this->headers, $this->package, $this->method, $code)->assertCreated();

    // The first use is held, so the code is gone for everyone else.
    previewCode(authHeaders($other), $this->package, $code)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');

    // And this user cannot take a second use of the same code.
    $secondPackage = adPackage(['name' => ['ar' => 'باقة تالتة']]);
    previewCode($this->headers, $secondPackage, $code)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');
});

it('stops a user after too many wrong codes', function () {
    $batch = couponBatch(couponPartner());
    $code = couponOf($batch)->code;

    foreach (range(1, 5) as $attempt) {
        previewCode($this->headers, $this->package, 'WRONG'.str_pad((string) $attempt, 6, '0', STR_PAD_LEFT))
            ->assertStatus(422);
    }

    previewCode($this->headers, $this->package, $code)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');
});

it('stores the original price, the discount and the amount to pay', function () {
    $batch = couponBatch(couponPartner(), ['discount_type' => 'fixed', 'discount_value' => 125]);
    $code = couponOf($batch)->code;

    buyWithCode($this->headers, $this->package, $this->method, $code)
        ->assertCreated()
        ->assertJsonPath('data.price', '500.00')
        ->assertJsonPath('data.discount_amount', '125.00')
        ->assertJsonPath('data.total_amount', '375.00');

    $request = PaymentRequest::query()->firstOrFail();
    $usage = CouponUsage::query()->firstOrFail();

    expect($request->coupon_reference)->toBe((string) $usage->getKey())
        ->and($usage->status)->toBe(CouponUsageStatus::Reserved)
        ->and($usage->payment_request_id)->toBe($request->getKey())
        ->and($usage->user_id)->toBe($this->user->getKey());
});

it('counts a batch total limit across its codes', function () {
    $batch = couponBatch(couponPartner(), ['total_uses' => 1, 'uses_per_code' => 5]);
    $first = couponOf($batch, 0)->code;
    $second = couponOf($batch, 1)->code;

    $other = User::factory()->create();

    buyWithCode($this->headers, $this->package, $this->method, $first)->assertCreated();

    previewCode(authHeaders($other), $this->package, $second)
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');
});
