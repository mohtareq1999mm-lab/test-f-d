<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\User;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Models\ReportReason;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E9-04..E9-05: reporting an ad, and the admin queue behind it
|--------------------------------------------------------------------------
|
| A report is a signal. It never suspends an ad by itself; an admin reads it
| and either closes it or suspends the ad, and both outcomes are logged.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->admin = adAdmin();
    $this->admin->givePermissionTo('content.manage');
    $this->adminHeaders = authHeaders($this->admin);
    $this->ad = paidLiveAd($this->adminHeaders, $this->category);

    $this->reason = ReportReason::create([
        'name' => ['ar' => 'إعلان مخالف', 'en' => 'Against the rules'],
        'is_active' => true,
        'position' => 1,
    ]);
});

it('files a report and keeps the ad live', function () {
    $user = User::factory()->create();

    withAuth(authHeaders($user))
        ->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', [
            'report_reason_id' => $this->reason->getKey(),
            'note' => 'الرقم لا يعمل',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'open');

    expect($this->ad->refresh()->status)->toBe(AdStatus::Live)
        ->and(AuditLog::where('action', 'report.filed')->count())->toBe(1);
});

it('refuses reporting your own ad', function () {
    $owner = $this->ad->user;

    withAuth(authHeaders($owner))
        ->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', [])
        ->assertUnprocessable();
});

it('allows one open report per user per ad, and a new one after it is handled', function () {
    $user = User::factory()->create();
    $headers = authHeaders($user);

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', [])->assertCreated();

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', [])
        ->assertUnprocessable();

    $report = Report::firstOrFail();
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reports/{$report->getKey()}/handle", ['note' => 'تم الفحص'])->assertOk();

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', [])->assertCreated();
});

it('lists the open reports for the admin and handles one with a note', function () {
    $user = User::factory()->create();
    withAuth(authHeaders($user))->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', ['report_reason_id' => $this->reason->getKey()])->assertCreated();

    withAuth($this->adminHeaders)->getJson('/api/v1/admin/reports?status=open')->assertOk()->assertJsonCount(1, 'data');

    $report = Report::firstOrFail();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reports/{$report->getKey()}/handle", ['note' => 'لا مخالفة'])
        ->assertOk()
        ->assertJsonPath('data.status', 'handled')
        ->assertJsonPath('data.handler_note', 'لا مخالفة');

    expect($report->refresh()->handled_by)->toBe($this->admin->getKey())
        ->and(AuditLog::where('action', 'report.handled')->count())->toBe(1);
});

it('suspends the ad from a report and closes the report', function () {
    $user = User::factory()->create();
    withAuth(authHeaders($user))->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', ['report_reason_id' => $this->reason->getKey()])->assertCreated();

    $report = Report::firstOrFail();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reports/{$report->getKey()}/suspend", ['note' => 'محتوى مخالف'])
        ->assertOk()
        ->assertJsonPath('data.status', 'handled');

    expect($this->ad->refresh()->status)->toBe(AdStatus::Suspended)
        ->and($this->ad->suspension_reason)->toBe('محتوى مخالف')
        ->and(AuditLog::where('action', 'ad.suspended')->count())->toBe(1);
});

it('refuses handling a report twice', function () {
    $user = User::factory()->create();
    withAuth(authHeaders($user))->postJson('/api/v1/ads/'.$this->ad->getKey().'/reports', [])->assertCreated();

    $report = Report::firstOrFail();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reports/{$report->getKey()}/handle", [])->assertOk();
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reports/{$report->getKey()}/handle", [])->assertUnprocessable();
});

it('lets the admin manage the reasons and offers the active ones to visitors', function () {
    withAuth($this->adminHeaders)->postJson('/api/v1/admin/report-reasons', [
        'name' => ['ar' => 'محتوى مكرر', 'en' => 'Duplicate'],
        'position' => 2,
    ])->assertCreated();

    withAuth([])->getJson('/api/v1/report-reasons')->assertOk()->assertJsonCount(2, 'data');

    $created = ReportReason::where('position', 2)->firstOrFail();

    withAuth($this->adminHeaders)->patchJson("/api/v1/admin/report-reasons/{$created->getKey()}", ['is_active' => false])->assertOk();

    withAuth([])->getJson('/api/v1/report-reasons')->assertOk()->assertJsonCount(1, 'data');
});

it('keeps the reasons area behind the content permission', function () {
    $plain = User::factory()->create();

    withAuth(authHeaders($plain))->postJson('/api/v1/admin/report-reasons', ['name' => ['ar' => 'سوء استخدام']])
        ->assertForbidden();
});
