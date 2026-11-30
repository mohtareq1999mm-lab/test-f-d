<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SettingService;
use App\Modules\Packages\Models\Package;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Services\InvoiceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E5-06: the invoice
|--------------------------------------------------------------------------
|
| Written once at approval, numbered in sequence, frozen against later price
| changes, and rendered as an Arabic PDF that carries the signature image.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Notification::fake();

    $this->travelTo(CarbonImmutable::parse('2026-06-01 10:00:00'));

    $this->user = User::factory()->create();
    $this->userHeaders = authHeaders($this->user);

    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('payments.manage');
    $this->adminHeaders = authHeaders($this->admin);

    $this->method = PaymentMethod::query()->create([
        'name' => ['ar' => 'فودافون كاش'],
        'account_number' => '01000000000',
    ]);
});

function buyPackage(array $userHeaders, array $adminHeaders, Package $package, PaymentMethod $method): PaymentRequest
{
    withAuth($userHeaders)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $package->getKey(),
            'payment_method_id' => $method->getKey(),
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])
        ->assertCreated();

    $request = PaymentRequest::query()->latest('id')->firstOrFail();

    withAuth($adminHeaders)
        ->postJson("/api/v1/admin/payment-requests/{$request->getKey()}/approve")
        ->assertOk();

    return $request->refresh();
}

it('creates the invoice only on approval', function () {
    $package = adPackage();

    withAuth($this->userHeaders)
        ->post('/api/v1/my/payment-requests', [
            'package_id' => $package->getKey(),
            'payment_method_id' => $this->method->getKey(),
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
        ])
        ->assertCreated();

    expect(Invoice::query()->count())->toBe(0);
});

it('numbers the invoices in sequence', function () {
    $first = buyPackage($this->userHeaders, $this->adminHeaders, adPackage(), $this->method);
    $second = buyPackage($this->userHeaders, $this->adminHeaders, adPackage(['name' => ['ar' => 'باقة تانية']]), $this->method);

    expect($first->invoice->number)->toBe('INV-2026-000001')
        ->and($second->invoice->number)->toBe('INV-2026-000002');
});

it('freezes the numbers so a later price change does not touch the invoice', function () {
    $package = adPackage();
    $request = buyPackage($this->userHeaders, $this->adminHeaders, $package, $this->method);

    $package->forceFill(['price' => 900, 'name' => ['ar' => 'اسم جديد']])->save();

    $invoice = $request->invoice->refresh();

    expect((string) $invoice->price)->toBe('500.00')
        ->and((string) $invoice->total_amount)->toBe('500.00')
        ->and($invoice->package_name['ar'])->toBe('باقة برو')
        ->and($invoice->user_name)->toBe($this->user->name);
});

it('writes an Arabic PDF with the signature image from settings', function () {
    Storage::fake('public');
    Storage::disk('public')->put('invoices/signature.png', base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
    ));

    app(SettingService::class)->set('payments.invoice_signature_path', 'invoices/signature.png');

    $invoice = buyPackage($this->userHeaders, $this->adminHeaders, adPackage(), $this->method)->invoice;

    $media = $invoice->getMedia(Invoice::COLLECTION_PDF)->first();

    expect($media)->not->toBeNull();

    $bytes = Storage::disk($media->disk)->get($media->getPathRelativeToRoot());

    expect(substr($bytes, 0, 4))->toBe('%PDF')
        ->and(strlen($bytes))->toBeGreaterThan(2000)
        // The Arabic font mPDF shaped the text with.
        ->and(stripos($bytes, 'riyaz'))->not->toBeFalse()
        ->and(app(InvoiceService::class)->signaturePath())->not->toBeNull();
});

it('shows the discount line when a coupon was used', function () {
    $request = PaymentRequest::query()->create([
        'user_id' => $this->user->getKey(),
        'package_id' => adPackage()->getKey(),
        'payment_method_id' => $this->method->getKey(),
        'package_name' => ['ar' => 'باقة برو'],
        'price' => 500,
        'discount_amount' => 100,
        'total_amount' => 400,
        'coupon_code' => 'SAVE100',
        'status' => 'approved',
    ]);

    $invoice = app(InvoiceService::class)->issue($request, $this->admin);

    $html = view('invoices.pdf', [
        'invoice' => $invoice,
        'issuedOn' => '2026-06-01',
        'signature' => null,
    ])->render();

    expect($html)->toContain('خصم كوبون')
        ->and($html)->toContain('SAVE100')
        ->and($html)->toContain('400.00');
});

it('lets the owner list and download his invoices, and nobody else', function () {
    $invoice = buyPackage($this->userHeaders, $this->adminHeaders, adPackage(), $this->method)->invoice;

    withAuth($this->userHeaders)->getJson('/api/v1/my/invoices')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.number', $invoice->number)
        ->assertJsonPath('data.0.total_amount', '500.00');

    withAuth($this->userHeaders)->get("/api/v1/my/invoices/{$invoice->getKey()}/pdf")->assertOk();

    $stranger = User::factory()->create();

    withAuth(authHeaders($stranger))->getJson('/api/v1/my/invoices')->assertOk()->assertJsonCount(0, 'data');
    withAuth(authHeaders($stranger))->getJson("/api/v1/my/invoices/{$invoice->getKey()}")->assertNotFound();
    withAuth(authHeaders($stranger))->get("/api/v1/my/invoices/{$invoice->getKey()}/pdf")->assertNotFound();
});
