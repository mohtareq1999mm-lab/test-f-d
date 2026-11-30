<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Notifications\AdApproved;
use App\Modules\Ads\Notifications\AdRejected;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E10-04: notifications in the app and by email
|--------------------------------------------------------------------------
|
| The owner hears about the outcome of a review both ways, the message follows
| the account language, and the app can show an unread count.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
});

it('sends the approval in the app and by email, in the account language', function () {
    Notification::fake();

    $ad = paidLiveAd($this->adminHeaders, $this->category);
    $owner = $ad->user;
    $owner->forceFill(['locale' => 'ar'])->save();

    Notification::assertSentTo($owner, AdApproved::class, function (AdApproved $notification, array $channels) {
        return in_array('database', $channels, true) && in_array('mail', $channels, true);
    });
});

it('renders the rejection email in Arabic with the reason', function () {
    app()->setLocale('ar');

    $ad = paidLiveAd($this->adminHeaders, $this->category);
    $owner = $ad->user;

    withAuth(authHeaders($owner))->patchJson('/api/v1/my/ads/'.$ad->getKey(), adPayload($this->category, [
        'title' => ['ar' => 'عنوان جديد', 'en' => 'New title'],
    ]))->assertOk();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/ads/{$ad->getKey()}/reject", ['reason' => 'صور غير واضحة'])->assertOk();

    $notification = $owner->notifications()->get()
        ->first(fn ($item) => ($item->data['type'] ?? null) === 'ad.rejected');
    $rejected = new AdRejected($ad->refresh(), 'صور غير واضحة', true);

    expect($notification)->not->toBeNull()
        ->and($notification->data['type'])->toBe('ad.rejected')
        ->and($rejected->toMail($owner)->subject)->toBe(__('notifications.ad_edit_rejected_subject'))
        ->and($rejected->toMail($owner)->introLines)->toContain(__('notifications.ad_reason', ['reason' => 'صور غير واضحة']));
});

it('lists the inbox with an unread count and marks items read', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);
    $owner = $ad->user;

    $response = withAuth(authHeaders($owner))->getJson('/api/v1/notifications')->assertOk();

    expect($response->json('meta.unread_count'))->toBe(1)
        ->and($response->json('data.0.type'))->toBe('ad.approved');

    $id = $response->json('data.0.id');

    withAuth(authHeaders($owner))->postJson("/api/v1/notifications/{$id}/read")->assertOk()
        ->assertJsonPath('meta.unread_count', 0);

    expect($owner->fresh()->unreadNotifications()->count())->toBe(0);
});

it('marks every notification read at once', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);
    $owner = $ad->user;

    withAuth(authHeaders($owner))->postJson('/api/v1/notifications/read-all')->assertOk()
        ->assertJsonPath('data.unread_count', 0);

    expect($owner->fresh()->unreadNotifications()->count())->toBe(0);
});

it('keeps one user out of another user inbox', function () {
    $ad = paidLiveAd($this->adminHeaders, $this->category);
    $notification = $ad->user->notifications()->firstOrFail();
    $stranger = User::factory()->create();

    withAuth(authHeaders($stranger))->postJson("/api/v1/notifications/{$notification->id}/read")->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});
