<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Payments\Domain\Enums\PaymentMethodType;
use App\Modules\Payments\Models\PaymentMethod;

/*
|--------------------------------------------------------------------------
| E5-01: payment methods
|--------------------------------------------------------------------------
|
| The Admin adds the ways a user can pay, with instructions and an account
| number, and can change the number or take a method out of the flow.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('payments.manage');
    $this->adminHeaders = authHeaders($this->admin);
});

function methodPayload(array $overrides = []): array
{
    return array_merge([
        'name' => ['ar' => 'فودافون كاش', 'en' => 'Vodafone Cash'],
        'instructions' => ['ar' => 'حوّل المبلغ على الرقم ده وارفع صورة التحويل.'],
        'account_number' => '01000000000',
    ], $overrides);
}

it('adds a payment method with its instructions and number', function () {
    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/payment-methods', methodPayload())
        ->assertCreated()
        ->assertJsonPath('data.name.ar', 'فودافون كاش')
        ->assertJsonPath('data.type', 'manual')
        ->assertJsonPath('data.is_enabled', true);

    $method = PaymentMethod::query()->firstOrFail();

    expect($method->type)->toBe(PaymentMethodType::Manual)
        ->and($method->account_number)->toBe('01000000000');

    $this->assertDatabaseHas('audit_logs', ['action' => 'payment_method.created']);
});

it('refuses a method without an Arabic name', function () {
    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/payment-methods', methodPayload(['name' => ['en' => 'Vodafone Cash']]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('name.ar');
});

it('accepts a method with no English name', function () {
    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/payment-methods', methodPayload(['name' => ['ar' => 'إنستاباي']]))
        ->assertCreated();

    expect(PaymentMethod::query()->firstOrFail()->name['en'] ?? null)->toBeNull();
});

it('shows the changed account number at once', function () {
    $method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);

    withAuth([])->getJson('/api/v1/payment-methods')->assertOk()->assertJsonPath('data.0.account_number', '01000000000');

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/payment-methods/{$method->getKey()}", ['account_number' => '01011111111'])
        ->assertOk();

    withAuth([])->getJson('/api/v1/payment-methods')->assertOk()->assertJsonPath('data.0.account_number', '01011111111');

    $this->assertDatabaseHas('audit_logs', ['action' => 'payment_method.updated']);
});

it('does not offer a disabled method', function () {
    $method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);

    withAuth($this->adminHeaders)
        ->patchJson("/api/v1/admin/payment-methods/{$method->getKey()}", ['is_enabled' => false])
        ->assertOk();

    withAuth([])->getJson('/api/v1/payment-methods')->assertOk()->assertJsonCount(0, 'data');

    // The Admin still sees it, so he can switch it back on.
    withAuth($this->adminHeaders)->getJson('/api/v1/admin/payment-methods')->assertOk()->assertJsonCount(1, 'data');
});

it('lists the methods in the admin order', function () {
    PaymentMethod::query()->create(['name' => ['ar' => 'تاني'], 'account_number' => '2', 'position' => 2]);
    PaymentMethod::query()->create(['name' => ['ar' => 'أول'], 'account_number' => '1', 'position' => 1]);

    $response = withAuth([])->getJson('/api/v1/payment-methods')->assertOk();

    expect(collect($response->json('data'))->pluck('name.ar')->all())->toBe(['أول', 'تاني']);
});

it('refuses a type other than manual', function () {
    withAuth($this->adminHeaders)
        ->postJson('/api/v1/admin/payment-methods', methodPayload(['type' => 'card']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('type');
});

it('refuses the admin screen without the payments permission', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    withAuth($headers)->getJson('/api/v1/admin/payment-methods')->assertForbidden();
    withAuth($headers)->postJson('/api/v1/admin/payment-methods', methodPayload())->assertForbidden();
});
