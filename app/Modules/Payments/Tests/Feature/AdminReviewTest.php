<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Notifications\PaymentApproved;
use App\Modules\Payments\Notifications\PaymentRejected;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| E5-03 and E5-05: the Admin reviews a request
|--------------------------------------------------------------------------
|
| The pending list, the proof behind the payments permission, and the two
| decisions: approve (everything at once) or reject with a reason the user
| reads.
|
*/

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

    withAuth($this->userHeaders)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $this->package->getKey(),
            'payment_method_id' => $this->method->getKey(),
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])
        ->assertCreated();

    $this->request = PaymentRequest::query()->firstOrFail();
});

it('lists the waiting requests with what the reviewer needs', function () {
    $other = adPackage(['name' => ['ar' => 'باقة تانية'], 'price' => 300]);
    PaymentRequest::query()->create([
        'user_id' => $this->user->getKey(),
        'package_id' => $other->getKey(),
        'payment_method_id' => $this->method->getKey(),
        'package_name' => $other->name,
        'price' => 300,
        'total_amount' => 300,
        'status' => PaymentRequestStatus::Rejected,
        'rejection_reason' => 'الصورة مش واضحة',
    ]);

    withAuth($this->adminHeaders)->getJson('/api/v1/admin/payment-requests')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->request->getKey())
        ->assertJsonPath('data.0.total_amount', '500.00')
        ->assertJsonPath('data.0.payment_method.account_number', '01000000000')
        ->assertJsonPath('data.0.user.email', $this->user->email);

    withAuth($this->adminHeaders)->getJson('/api/v1/admin/payment-requests?status=all')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    withAuth($this->adminHeaders)->getJson("/api/v1/admin/payment-requests?package_id={$other->getKey()}&status=all")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rejection_reason', 'الصورة مش واضحة');
});

it('keeps the proof behind the payments permission', function () {
    withAuth($this->adminHeaders)->get("/api/v1/admin/payment-requests/{$this->request->getKey()}/proof")->assertOk();

    $plain = User::factory()->create();

    withAuth(authHeaders($plain))->get("/api/v1/admin/payment-requests/{$this->request->getKey()}/proof")->assertForbidden();
    withAuth($this->userHeaders)->get("/api/v1/admin/payment-requests/{$this->request->getKey()}/proof")->assertForbidden();
});

it('approves a request into a subscription and an invoice', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $request = $this->request->refresh();
    $subscription = Subscription::query()->firstOrFail();
    $invoice = Invoice::query()->firstOrFail();

    expect($request->status)->toBe(PaymentRequestStatus::Approved)
        ->and($request->subscription_id)->toBe($subscription->getKey())
        ->and($request->invoice_id)->toBe($invoice->getKey())
        ->and($subscription->status)->toBe(SubscriptionStatus::Approved)
        ->and($subscription->starts_at)->toBeNull()
        ->and($invoice->total_amount)->toBe('500.00')
        ->and($invoice->number)->toStartWith('INV-'.now()->year.'-');

    Notification::assertSentTo($this->user, PaymentApproved::class);

    $this->assertDatabaseHas('audit_logs', ['action' => 'payment_request.approved']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'invoice.issued']);
});

it('rejects with a reason and tells the user', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/reject", [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/reject", [
            'reason' => 'المبلغ المحوّل أقل من قيمة الباقة',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_reason', 'المبلغ المحوّل أقل من قيمة الباقة');

    expect(Invoice::query()->count())->toBe(0)
        ->and(Subscription::query()->count())->toBe(0);

    Notification::assertSentTo($this->user, PaymentRejected::class);

    $this->assertDatabaseHas('audit_logs', ['action' => 'payment_request.rejected']);
});

it('lets the user send a new request after a rejection', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/reject", ['reason' => 'الصورة مش واضحة'])
        ->assertOk();

    withAuth($this->userHeaders)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $this->package->getKey(),
            'payment_method_id' => $this->method->getKey(),
            'proof' => UploadedFile::fake()->image('receipt-2.jpg'),
        ])
        ->assertCreated();

    expect(PaymentRequest::query()->pending()->count())->toBe(1)
        ->and(PaymentRequest::query()->count())->toBe(2);
});

it('refuses a second decision on a request already reviewed', function () {
    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/approve")
        ->assertOk();

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/approve")
        ->assertStatus(422);

    withAuth($this->adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/reject", ['reason' => 'متأخر'])
        ->assertStatus(422);

    expect(Subscription::query()->count())->toBe(1)
        ->and(Invoice::query()->count())->toBe(1);
});

it('refuses the review screen without the payments permission', function () {
    $plain = User::factory()->create();
    $headers = authHeaders($plain);

    withAuth($headers)->getJson('/api/v1/admin/payment-requests')->assertForbidden();
    withAuth($headers)->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/approve")->assertForbidden();
    withAuth($headers)->postJson("/api/v1/admin/payment-requests/{$this->request->getKey()}/reject", ['reason' => 'x'])->assertForbidden();
});
