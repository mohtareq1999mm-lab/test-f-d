<?php

use App\Modules\Accounts\Database\Seeders\RolesAndPermissionsSeeder;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Catalog\Database\Seeders\FieldTypesSeeder;
use App\Modules\Core\Database\Seeders\SettingsSeeder;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\User;
use App\Modules\Reviews\Models\Review;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| E9-01..E9-03: reviews, moderation, and the stars that count
|--------------------------------------------------------------------------
|
| A review is earned by a real contact with the ad, waits for a moderator, and
| only then moves the ad's counters and the advertiser's average.
|
*/

beforeEach(function () {
    $this->seed([RolesAndPermissionsSeeder::class, FieldTypesSeeder::class, SettingsSeeder::class]);

    Storage::fake('public');

    $this->category = adCategory();
    $this->admin = adAdmin();
    $this->adminHeaders = authHeaders($this->admin);
    $this->ad = paidLiveAd($this->adminHeaders, $this->category);
});

function reviewer(Ad $ad): array
{
    $user = User::factory()->create();

    AdContactEvent::create(['ad_id' => $ad->getKey(), 'user_id' => $user->getKey(), 'type' => AdContactEvent::TYPE_REVEAL]);

    return [$user, authHeaders($user)];
}

it('refuses a review from a visitor who never contacted the ad', function () {
    $stranger = User::factory()->create();

    withAuth(authHeaders($stranger))
        ->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ad');

    expect(Review::count())->toBe(0);
});

it('accepts a review from a visitor who contacted the ad, pending moderation', function () {
    [$user, $headers] = reviewer($this->ad);

    withAuth($headers)
        ->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', [
            'ad_rating' => 4,
            'advertiser_rating' => 5,
            'comment' => 'تعامل ممتاز',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    expect(Review::where('user_id', $user->getKey())->value('status')->value)->toBe('pending');
});

it('refuses the owner reviewing their own ad', function () {
    $owner = $this->ad->user;

    AdContactEvent::create(['ad_id' => $this->ad->getKey(), 'user_id' => $owner->getKey(), 'type' => AdContactEvent::TYPE_CALL]);

    withAuth(authHeaders($owner))
        ->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5])
        ->assertUnprocessable();
});

it('allows one review per user per ad', function () {
    [$user, $headers] = reviewer($this->ad);

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5])->assertCreated();

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ad');
});

it('requires the ad stars and validates the range, with advertiser stars optional', function () {
    [, $headers] = reviewer($this->ad);

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ad_rating');

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 6])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ad_rating');
});

it('keeps pending reviews out of the public list until approved', function () {
    [$user, $headers] = reviewer($this->ad);

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5, 'comment' => 'جيد'])->assertCreated();

    $review = Review::firstOrFail();

    withAuth([])->getJson('/api/v1/ads/'.$this->ad->getKey().'/reviews')->assertOk()->assertJsonCount(0, 'data');

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reviews/{$review->getKey()}/approve")->assertOk();

    withAuth([])->getJson('/api/v1/ads/'.$this->ad->getKey().'/reviews')->assertOk()->assertJsonCount(1, 'data');

    $this->ad->refresh();

    expect($this->ad->reviews_count)->toBe(1)
        ->and((float) $this->ad->rating_avg)->toBe(5.0)
        ->and($this->ad->good_reviews_count)->toBe(1);
});

it('counts good reviews separately and averages the advertiser stars', function () {
    [$first, $firstHeaders] = reviewer($this->ad);
    [$second, $secondHeaders] = reviewer($this->ad);

    withAuth($firstHeaders)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5, 'advertiser_rating' => 4])->assertCreated();
    withAuth($secondHeaders)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 3, 'advertiser_rating' => 2])->assertCreated();

    $ids = Review::pluck('id')->all();

    withAuth($this->adminHeaders)->postJson('/api/v1/admin/reviews/bulk-approve', ['ids' => $ids])->assertOk()->assertJsonPath('data.approved', 2);

    $this->ad->refresh();

    expect($this->ad->reviews_count)->toBe(2)
        ->and($this->ad->good_reviews_count)->toBe(1)
        ->and((float) $this->ad->rating_avg)->toBe(4.0)
        ->and((float) $this->ad->advertiser_rating_avg)->toBe(3.0);

    // One audit entry per review, even in a bulk decision.
    expect(AuditLog::where('action', 'review.approved')->count())->toBe(2);

    withAuth([])->getJson('/api/v1/ads/'.$this->ad->address())
        ->assertOk()
        ->assertJsonPath('data.rating.advertiser.average', 3);
});

it('rejects a review with an optional reason and leaves the counters alone', function () {
    [$user, $headers] = reviewer($this->ad);

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 1])->assertCreated();

    $review = Review::firstOrFail();

    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reviews/{$review->getKey()}/reject", [])->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    $this->ad->refresh();

    expect($this->ad->reviews_count)->toBe(0)
        ->and((float) $this->ad->rating_avg)->toBe(0.0)
        ->and($review->refresh()->rejection_reason)->toBeNull();
});

it('sends an edited review back to the queue and drops its stars', function () {
    [$user, $headers] = reviewer($this->ad);

    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5])->assertCreated();

    $review = Review::firstOrFail();
    withAuth($this->adminHeaders)->postJson("/api/v1/admin/reviews/{$review->getKey()}/approve")->assertOk();

    withAuth($headers)->patchJson("/api/v1/reviews/{$review->getKey()}", ['ad_rating' => 2])->assertOk()
        ->assertJsonPath('data.status', 'pending');

    $this->ad->refresh();

    expect($this->ad->reviews_count)->toBe(0)
        ->and($review->refresh()->ad_rating)->toBe(2);
});

it('refuses a review edit from someone who did not write it', function () {
    [, $headers] = reviewer($this->ad);
    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5])->assertCreated();

    $review = Review::firstOrFail();
    $other = User::factory()->create();

    withAuth(authHeaders($other))->patchJson("/api/v1/reviews/{$review->getKey()}", ['ad_rating' => 1])
        ->assertUnprocessable();
});

it('lists the moderation queue by status for the admin', function () {
    [$user, $headers] = reviewer($this->ad);
    withAuth($headers)->postJson('/api/v1/ads/'.$this->ad->getKey().'/reviews', ['ad_rating' => 5])->assertCreated();

    withAuth($this->adminHeaders)->getJson('/api/v1/admin/reviews?status=pending')->assertOk()->assertJsonCount(1, 'data');

    withAuth($this->adminHeaders)->getJson('/api/v1/admin/reviews?status=approved')->assertOk()->assertJsonCount(0, 'data');
});
