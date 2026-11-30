<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E11-08: the launch journeys, end to end
|--------------------------------------------------------------------------
|
| Each test walks a whole journey the way the frontend will: register and
| verify, post a free ad and get it approved, edit a live ad, buy a package
| with a coupon and receive an invoice, reveal contact and leave a review,
| and let the subscription end stop the ads.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');
    Storage::fake('local');
    Notification::fake();

    $this->category = searchCategory();
    $this->admin = adAdmin();
    $this->admin->givePermissionTo('payments.manage');
    $this->adminHeaders = authHeaders($this->admin);

    $this->method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);
});

it('walks a free ad from registration to an approved edit', function () {
    $owner = User::factory()->create();
    $headers = authHeaders($owner);

    $ad = submitAd($headers, $this->category);

    expect($ad->status)->toBe(AdStatus::Pending);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    $ad->refresh();

    expect($ad->status)->toBe(AdStatus::Live);

    withAuth([])->getJson('/api/v1/ads/'.$ad->address())->assertOk();

    // The edit waits while the approved version keeps being the public one.
    withAuth($headers)->patchJson("/api/v1/my/ads/{$ad->getKey()}", adPayload($this->category, [
        'title' => ['ar' => 'عنوان جديد', 'en' => 'New title'],
    ]))->assertOk();

    expect($ad->refresh()->status)->toBe(AdStatus::Live);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    withAuth([])->getJson('/api/v1/ads/'.$ad->refresh()->address())
        ->assertOk()
        ->assertJsonPath('data.title.ar', 'عنوان جديد');
});

it('walks a paid purchase from a coupon to a running subscription and an invoice', function () {
    $owner = User::factory()->create();
    $headers = authHeaders($owner);
    $package = adPackage();

    $batch = couponBatch(couponPartner(), ['discount_type' => 'percent', 'discount_value' => 10]);
    $code = couponOf($batch)->code;

    withAuth($headers)->post('/api/v1/my/payment-requests', [
        'package_id' => $package->getKey(),
        'payment_method_id' => $this->method->getKey(),
        'coupon_code' => $code,
        'proof' => UploadedFile::fake()->image('receipt.jpg'),
    ])->assertCreated();

    $request = PaymentRequest::query()->firstOrFail();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/approve")->assertOk();

    expect(Invoice::query()->where('user_id', $owner->getKey())->count())->toBe(1)
        ->and(Subscription::query()->where('user_id', $owner->getKey())->count())->toBe(1);

    $ad = submitAd($headers, $this->category, ['funding' => 'package']);

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    expect(Subscription::query()->where('user_id', $owner->getKey())->firstOrFail()->status->value)->toBe('active');
});

it('walks contact, review and the rating box', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);
    $visitor = User::factory()->create();
    $visitorHeaders = authHeaders($visitor);

    withAuth($visitorHeaders)->getJson("/api/v1/ads/{$ad->getKey()}/contact")
        ->assertOk()
        ->assertJsonPath('data.whatsapp', $ad->whatsapp_number);

    withAuth($visitorHeaders)->postJson("/api/v1/ads/{$ad->getKey()}/contact-events", ['type' => 'reveal'])->assertCreated();

    withAuth($visitorHeaders)->postJson("/api/v1/ads/{$ad->getKey()}/reviews", ['ad_rating' => 5, 'comment' => 'ممتاز'])
        ->assertCreated();

    $review = $ad->reviews()->firstOrFail();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reviews/{$review->getKey()}/approve")->assertOk();

    withAuth([])->getJson('/api/v1/ads/'.$ad->address())
        ->assertOk()
        ->assertJsonPath('data.rating.ad.average', 5)
        ->assertJsonPath('data.rating.ad.count', 1);
});

it('stops the ads when the subscription ends', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);

    // The package is what ends; its ads stop with it.
    Subscription::query()->where('user_id', $ad->user_id)->firstOrFail()
        ->forceFill(['ends_at' => now()->subDay()])->save();

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($ad->refresh()->status)->not->toBe(AdStatus::Live);

    withAuth([])->getJson('/api/v1/ads/'.$ad->refresh()->address())->assertNotFound();
});
