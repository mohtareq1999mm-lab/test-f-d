<?php

namespace App\Modules\Reviews\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Review;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reviews are earned: a visitor may review an ad only after they showed real
 * interest in it (revealed the number, opened WhatsApp, or pressed call), and
 * only once. Stars count only after a moderator approves them.
 */
class ReviewService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function eligible(Ad $ad, User $user): bool
    {
        if ((int) $ad->user_id === (int) $user->getKey()) {
            return false;
        }

        return AdContactEvent::query()
            ->where('ad_id', $ad->getKey())
            ->where('user_id', $user->getKey())
            ->exists();
    }

    /**
     * @param  array{ad_rating:int, advertiser_rating?:int|null, comment?:string|null}  $data
     */
    public function submit(Ad $ad, User $user, array $data): Review
    {
        if (! $this->eligible($ad, $user)) {
            throw ValidationException::withMessages(['ad' => __('reviews.not_eligible')]);
        }

        $exists = Review::query()
            ->where('ad_id', $ad->getKey())
            ->where('user_id', $user->getKey())
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['ad' => __('reviews.already_reviewed')]);
        }

        $review = Review::create([
            'ad_id' => $ad->getKey(),
            'user_id' => $user->getKey(),
            'ad_rating' => (int) $data['ad_rating'],
            'advertiser_rating' => $data['advertiser_rating'] ?? null,
            'comment' => $data['comment'] ?? null,
            'status' => ReviewStatus::Pending,
        ]);

        $this->audit->record('review.submitted', $review, [], [
            'ad_id' => $ad->getKey(),
            'ad_rating' => $review->ad_rating,
            'status' => ReviewStatus::Pending->value,
        ], $user);

        return $review;
    }

    /**
     * An edited review goes back to the queue: the words a moderator read are
     * no longer the words on the page.
     *
     * @param  array{ad_rating?:int, advertiser_rating?:int|null, comment?:string|null}  $data
     */
    public function update(Review $review, User $user, array $data): Review
    {
        if ((int) $review->user_id !== (int) $user->getKey()) {
            throw ValidationException::withMessages(['review' => __('reviews.not_author')]);
        }

        $old = ['status' => $review->status->value, 'ad_rating' => $review->ad_rating];

        $review->fill($data);
        $review->forceFill([
            'status' => ReviewStatus::Pending,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ])->save();

        $this->refreshCounts($review->ad);

        $this->audit->record('review.updated', $review, $old, [
            'status' => ReviewStatus::Pending->value,
            'ad_rating' => $review->ad_rating,
        ], $user);

        return $review;
    }

    public function approve(Review $review, User $admin): Review
    {
        if (! $review->isPending()) {
            throw ValidationException::withMessages(['review' => __('reviews.not_pending')]);
        }

        $review->forceFill([
            'status' => ReviewStatus::Approved,
            'rejection_reason' => null,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
        ])->save();

        $this->refreshCounts($review->ad);

        $this->audit->record('review.approved', $review, ['status' => ReviewStatus::Pending->value], [
            'status' => ReviewStatus::Approved->value,
        ], $admin);

        return $review;
    }

    public function reject(Review $review, User $admin, ?string $reason = null): Review
    {
        if (! $review->isPending()) {
            throw ValidationException::withMessages(['review' => __('reviews.not_pending')]);
        }

        $review->forceFill([
            'status' => ReviewStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
        ])->save();

        $this->refreshCounts($review->ad);

        $this->audit->record('review.rejected', $review, ['status' => ReviewStatus::Pending->value], [
            'status' => ReviewStatus::Rejected->value,
            'reason' => $reason,
        ], $admin);

        return $review;
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkApprove(array $ids, User $admin): int
    {
        return $this->bulk($ids, $admin, ReviewStatus::Approved, null);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkReject(array $ids, User $admin, ?string $reason = null): int
    {
        return $this->bulk($ids, $admin, ReviewStatus::Rejected, $reason);
    }

    /**
     * Each review gets its own audit entry, even in a bulk decision, so the log
     * can answer "who decided this one" without reading a batch record.
     *
     * @param  array<int, int|string>  $ids
     */
    private function bulk(array $ids, User $admin, ReviewStatus $to, ?string $reason): int
    {
        $reviews = Review::query()->whereIn('id', $ids)->where('status', ReviewStatus::Pending)->get();
        $count = 0;

        foreach ($reviews as $review) {
            $review->forceFill([
                'status' => $to,
                'rejection_reason' => $to === ReviewStatus::Rejected ? $reason : null,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ])->save();

            $this->audit->record(
                $to === ReviewStatus::Approved ? 'review.approved' : 'review.rejected',
                $review,
                ['status' => ReviewStatus::Pending->value],
                ['status' => $to->value, 'reason' => $reason, 'bulk' => true],
                $admin,
            );

            $count++;
        }

        foreach ($reviews->pluck('ad_id')->unique() as $adId) {
            $ad = Ad::find($adId);
            if ($ad !== null) {
                $this->refreshCounts($ad);
            }
        }

        return $count;
    }

    /**
     * Rebuild the ad's counters from the approved reviews, and the advertiser's
     * average from all approved reviews on all their ads.
     */
    public function refreshCounts(?Ad $ad): void
    {
        if ($ad === null) {
            return;
        }

        $stats = DB::table('reviews')
            ->where('ad_id', $ad->getKey())
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('count(*) as total, avg(ad_rating) as average, sum(case when ad_rating >= 4 then 1 else 0 end) as good')
            ->first();

        $advertiserAverage = DB::table('reviews')
            ->join('ads', 'ads.id', '=', 'reviews.ad_id')
            ->where('ads.user_id', $ad->user_id)
            ->where('reviews.status', ReviewStatus::Approved->value)
            ->whereNotNull('reviews.advertiser_rating')
            ->avg('reviews.advertiser_rating');

        $ad->forceFill([
            'reviews_count' => (int) ($stats->total ?? 0),
            'good_reviews_count' => (int) ($stats->good ?? 0),
            'rating_avg' => round((float) ($stats->average ?? 0), 2),
            'advertiser_rating_avg' => round((float) ($advertiserAverage ?? 0), 2),
        ])->save();

        $ad->searchable();
    }
}
