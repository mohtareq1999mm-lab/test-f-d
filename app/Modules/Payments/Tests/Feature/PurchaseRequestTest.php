<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Package;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E5-02: purchase request
|--------------------------------------------------------------------------
|
| The user picks a package and a method, pays outside the platform and sends
| the proof. Until then the request is not submitted, and one package never
| collects two waiting requests.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('local');

    $this->user = User::factory()->create();
    $this->headers = authHeaders($this->user);

    $this->package = adPackage();
    $this->method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);
});

function requestPayload(Package $package, PaymentMethod $method, array $overrides = []): array
{
    return array_merge([
        'package_id' => $package->getKey(),
        'payment_method_id' => $method->getKey(),
    ], $overrides);
}

function sendRequest(array $headers, array $payload, ?UploadedFile $proof = null)
{
    if ($proof !== null) {
        $payload['proof'] = $proof;
    }

    return withAuth($headers)->post('/api/v1/my/payment-requests', $payload);
}

it('submits a request with the proof and the price of the moment', function () {
    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('receipt.jpg'))
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.total_amount', '500.00');

    $request = PaymentRequest::query()->firstOrFail();

    expect($request->status)->toBe(PaymentRequestStatus::Pending)
        ->and($request->proof())->not->toBeNull()
        ->and($request->package_name['ar'])->toBe('باقة برو');

    $this->assertDatabaseHas('audit_logs', ['action' => 'payment_request.submitted']);
});

it('refuses a request with no proof', function () {
    sendRequest($this->headers, requestPayload($this->package, $this->method))
        ->assertStatus(422)
        ->assertJsonValidationErrors('proof');

    expect(PaymentRequest::query()->count())->toBe(0);
});

it('refuses a second waiting request for the same package', function () {
    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('one.jpg'))
        ->assertCreated();

    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('two.jpg'))
        ->assertStatus(422)
        ->assertJsonValidationErrors('package_id');

    expect(PaymentRequest::query()->count())->toBe(1);
});

it('allows a waiting request on another package at the same time', function () {
    $other = adPackage(['name' => ['ar' => 'باقة ستاندرد', 'en' => 'Standard'], 'price' => 200]);

    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('one.jpg'))
        ->assertCreated();

    sendRequest($this->headers, requestPayload($other, $this->method), UploadedFile::fake()->image('two.jpg'))
        ->assertCreated();

    expect(PaymentRequest::query()->count())->toBe(2);
});

it('refuses a disabled method and a package that is not on sale', function () {
    $this->method->forceFill(['is_enabled' => false])->save();

    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('one.jpg'))
        ->assertStatus(422)
        ->assertJsonValidationErrors('payment_method_id');

    $this->method->forceFill(['is_enabled' => true])->save();
    $this->package->forceFill(['is_active' => false])->save();

    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('two.jpg'))
        ->assertStatus(422)
        ->assertJsonValidationErrors('package_id');
});

it('refuses a coupon code that does not exist', function () {
    sendRequest(
        $this->headers,
        requestPayload($this->package, $this->method, ['coupon_code' => 'WELCOME10']),
        UploadedFile::fake()->image('one.jpg'),
    )
        ->assertStatus(422)
        ->assertJsonValidationErrors('coupon_code');

    expect(PaymentRequest::query()->count())->toBe(0);
});

it('keeps a request pending however long it waits', function () {
    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('one.jpg'))
        ->assertCreated();

    $this->travel(60)->days();

    expect(PaymentRequest::query()->firstOrFail()->status)->toBe(PaymentRequestStatus::Pending);
});

it('shows a user his own requests only', function () {
    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('one.jpg'))
        ->assertCreated();

    $mine = PaymentRequest::query()->firstOrFail();
    $stranger = User::factory()->create();

    withAuth($this->headers)->getJson('/api/v1/my/payment-requests')->assertOk()->assertJsonCount(1, 'data');

    withAuth(authHeaders($stranger))->getJson('/api/v1/my/payment-requests')->assertOk()->assertJsonCount(0, 'data');
    withAuth(authHeaders($stranger))->getJson("/api/v1/my/payment-requests/{$mine->getKey()}")->assertNotFound();
    withAuth(authHeaders($stranger))->get("/api/v1/my/payment-requests/{$mine->getKey()}/proof")->assertNotFound();
});

it('lets the owner read his own proof', function () {
    sendRequest($this->headers, requestPayload($this->package, $this->method), UploadedFile::fake()->image('one.jpg'))
        ->assertCreated();

    $mine = PaymentRequest::query()->firstOrFail();

    withAuth($this->headers)->get("/api/v1/my/payment-requests/{$mine->getKey()}/proof")->assertOk();
});
