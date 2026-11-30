<?php

use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\FieldType;
use App\Modules\Core\Models\User;
use App\Modules\Coupons\Models\Coupon;
use App\Modules\Coupons\Models\CouponBatch;
use App\Modules\Coupons\Models\Partner;
use App\Modules\Coupons\Services\CouponBatchService;
use App\Modules\Coupons\Services\PartnerService;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Services\PackageService;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case
|--------------------------------------------------------------------------
|
| Feature tests run against the real application with a fresh in-memory
| SQLite database per test, so every scenario starts from an empty platform.
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature', ...glob(__DIR__.'/../app/Modules/*/Tests/Feature', GLOB_ONLYDIR));

uses(TestCase::class)->in('Unit', ...glob(__DIR__.'/../app/Modules/*/Tests/Unit', GLOB_ONLYDIR));

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
|
| A test runs several HTTP requests inside one process, while a real request
| always starts from a fresh container. Resetting the guards between requests
| keeps the second request honest about what the database now says.
|
*/

function forgetGuards(): void
{
    app('auth')->forgetGuards();
}

/*
|--------------------------------------------------------------------------
| Admin requests
|--------------------------------------------------------------------------
|
| The admin endpoints all authenticate with a JWT, so the tests share one
| header builder instead of repeating the bearer string.
|
*/

function asAdmin(string $token): array
{
    return ['Authorization' => "Bearer {$token}"];
}

/*
|--------------------------------------------------------------------------
| Ads
|--------------------------------------------------------------------------
|
| A category the tests can build an ad in, and the request body for one. The
| image field is what every category carries; the text field is the required
| answer a test can leave out to prove validation.
|
*/

function adCategory(string $slug = 'cars'): Category
{
    $category = Category::create(['name' => ['ar' => 'سيارات', 'en' => 'Cars'], 'slug' => $slug]);

    $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'images')->value('id'),
        'key' => 'images',
        'label' => ['ar' => 'الصور', 'en' => 'Images'],
        'is_required' => true,
        'position' => 1,
    ]);

    $category->fields()->create([
        'field_type_id' => FieldType::query()->where('key', 'short_text')->value('id'),
        'key' => 'model',
        'label' => ['ar' => 'الموديل', 'en' => 'Model'],
        'is_required' => true,
        'position' => 2,
    ]);

    return $category->refresh();
}

/**
 * @return array<string, mixed>
 */
function adPayload(Category $category, array $overrides = []): array
{
    $fields = [];

    foreach ($category->fields()->with('fieldType')->get() as $field) {
        if ($field->fieldType?->key === 'short_text') {
            $fields[$field->getKey()] = 'كورولا';
        }
    }

    return array_merge([
        'category_id' => $category->getKey(),
        'title' => ['ar' => 'شقة للإيجار', 'en' => 'Apartment for rent'],
        'description' => ['ar' => 'وصف الإعلان'],
        'fields' => $fields,
        'contact_whatsapp' => true,
        'whatsapp_number' => '+201000000003',
    ], $overrides);
}

/**
 * @return array<string, string>
 */
function authHeaders(User $user): array
{
    // Minting the token without logging the guard in keeps a test that holds
    // two users' headers honest: the request is whoever its bearer token says.
    forgetGuards();

    return [
        'Authorization' => 'Bearer '.JWTAuth::fromUser($user),
        'Accept' => 'application/json',
    ];
}

/**
 * Sends an ad through the API and returns it, so a test can start from a
 * pending ad without repeating the request body.
 */
function withAuth(array $headers)
{
    forgetGuards();

    $token = Str::after($headers['Authorization'] ?? '', 'Bearer ');

    if ($token !== '') {
        // The guard keeps the user it resolved for the rest of the test process,
        // so a request states who it is here instead of inheriting the user the
        // previous request authenticated as.
        app('auth')->guard('api')->setToken($token)->user();
    }

    test()->flushHeaders();

    return test()->withHeaders($headers);
}

function submitAd(array $headers, Category $category, array $overrides = []): Ad
{
    withAuth($headers)
        ->postJson('/api/v1/my/ads', adPayload($category, $overrides))
        ->assertCreated();

    return Ad::query()->latest('id')->firstOrFail();
}

function adAdmin(): User
{
    $admin = User::factory()->create();
    $admin->givePermissionTo('ads.manage');

    return $admin;
}

/**
 * A package the tests can sell: three ads, thirty days, and the rights the
 * Admin chose. Built through the service so its slots exist.
 */
function adPackage(array $overrides = []): Package
{
    $admin = User::factory()->create();

    return app(PackageService::class)->create(array_merge([
        'name' => ['ar' => 'باقة برو', 'en' => 'Pro'],
        'price' => 500,
        'ads_count' => 3,
        'period_days' => 30,
        'home_ads_count' => 1,
        'top_of_category' => true,
    ], $overrides), $admin);
}

/**
 * A subscription the tests can build an ad under.
 */
function adSubscription(User $user, ?Package $package = null, array $overrides = []): Subscription
{
    $package ??= adPackage();

    return app(SubscriptionService::class)->create(
        $user,
        $package,
        SubscriptionSource::Payment,
        null,
        $overrides['starts_at'] ?? null,
        $overrides['ends_at'] ?? null,
    );
}

/**
 * An admin who can run the coupon area.
 */
function couponAdmin(): User
{
    $admin = User::factory()->create();
    $admin->givePermissionTo('coupons.manage');

    return $admin;
}

/**
 * A partner the tests can hang batches under.
 */
function couponPartner(array $overrides = []): Partner
{
    return app(PartnerService::class)->create(array_merge([
        'name' => ['ar' => 'كنتاكي', 'en' => 'KFC'],
    ], $overrides), User::factory()->create());
}

/**
 * A batch with its codes already generated.
 */
function couponBatch(Partner $partner, array $overrides = []): CouponBatch
{
    return app(CouponBatchService::class)->create(array_merge([
        'partner_id' => $partner->getKey(),
        'name' => ['ar' => 'عرض نوفمبر', 'en' => 'November deal'],
        'quantity' => 10,
        'prefix' => 'KFC',
        'digits' => 6,
        'discount_type' => 'percent',
        'discount_value' => 10,
        'starts_at' => now()->subDay()->toDateString(),
        'ends_at' => now()->addMonth()->toDateString(),
        'uses_per_code' => 1,
        'uses_per_user' => 1,
    ], $overrides), User::factory()->create());
}

function couponOf(CouponBatch $batch, int $index = 0): Coupon
{
    return $batch->coupons()->orderBy('id')->skip($index)->firstOrFail();
}

/**
 * A category with the field types the filters and the price need: images, a
 * text, two numbers, a single choice and a yes/no, the last four filterable.
 */
function searchCategory(string $slug = 'search-cars'): Category
{
    $category = Category::create(['name' => ['ar' => 'سيارات', 'en' => 'Cars'], 'slug' => $slug]);

    $definitions = [
        ['images', 'images', true, false],
        ['model', 'short_text', true, false],
        ['price', 'number', false, true],
        ['year', 'number', false, true],
        ['gear', 'single_choice', false, true],
        ['negotiable', 'yes_no', false, true],
    ];

    foreach ($definitions as $position => [$key, $type, $required, $filterable]) {
        $field = $category->fields()->create([
            'field_type_id' => FieldType::query()->where('key', $type)->value('id'),
            'key' => $key,
            'label' => ['ar' => $key, 'en' => $key],
            'is_required' => $required,
            'is_filterable' => $filterable,
            'position' => $position + 1,
        ]);

        if ($key === 'gear') {
            $field->options()->create(['value' => 'automatic', 'name' => ['ar' => 'أوتوماتيك', 'en' => 'Automatic']]);
            $field->options()->create(['value' => 'manual', 'name' => ['ar' => 'مانيوال', 'en' => 'Manual']]);
        }
    }

    return $category->refresh();
}

/**
 * @param  array<string, mixed>  $values  answers by field key
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function searchAdPayload(Category $category, array $values = [], array $overrides = []): array
{
    $fields = [];

    foreach ($category->fields()->with('fieldType')->get() as $field) {
        if (array_key_exists($field->key, $values)) {
            $fields[$field->getKey()] = $values[$field->key];

            continue;
        }

        if ($field->fieldType?->key === 'short_text') {
            $fields[$field->getKey()] = 'كورولا';
        }
    }

    return array_merge([
        'category_id' => $category->getKey(),
        'title' => ['ar' => 'سيارة للبيع', 'en' => 'Car for sale'],
        'description' => ['ar' => 'وصف الإعلان'],
        'fields' => $fields,
        'contact_whatsapp' => true,
        'whatsapp_number' => '+201000000003',
    ], $overrides);
}

/**
 * A live ad: submitted by a user, approved by the admin.
 *
 * @param  array<string, mixed>  $values
 * @param  array<string, mixed>  $overrides
 */
function liveSearchAd(array $adminHeaders, Category $category, array $values = [], array $overrides = []): Ad
{
    withAuth(authHeaders(User::factory()->create()))
        ->postJson('/api/v1/my/ads', searchAdPayload($category, $values, $overrides))
        ->assertCreated();

    $ad = Ad::query()->latest('id')->firstOrFail();

    withAuth($adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    return $ad->refresh();
}

/**
 * A live ad bought through a package: the subscription starts on its first live
 * ad, so the ad is approved after the subscription exists.
 */
function paidLiveAd(array $adminHeaders, Category $category, ?User $owner = null, ?Package $package = null, array $overrides = []): Ad
{
    $owner ??= User::factory()->create();

    $subscription = adSubscription($owner, $package ?? adPackage());

    $ad = submitAd(authHeaders($owner), $category, array_merge(['funding' => 'package'], $overrides));

    app(SubscriptionService::class)->start($subscription->refresh());

    withAuth($adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/approve")->assertOk();

    return $ad->refresh();
}

/**
 * An admin who may control placement and edit content.
 */
function placementAdmin(): User
{
    $admin = User::factory()->create();
    $admin->givePermissionTo(['placement.manage', 'content.manage']);

    return $admin;
}
