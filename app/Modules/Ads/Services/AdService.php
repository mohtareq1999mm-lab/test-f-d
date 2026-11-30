<?php

namespace App\Modules\Ads\Services;

use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Ads\Actions\CreateAd;
use App\Modules\Ads\Actions\DeleteAd;
use App\Modules\Ads\Actions\MoveAdCategory;
use App\Modules\Ads\Actions\PauseAd;
use App\Modules\Ads\Actions\ReinstateAd;
use App\Modules\Ads\Actions\RejectAd;
use App\Modules\Ads\Actions\ResumeAd;
use App\Modules\Ads\Actions\SubmitAdEdit;
use App\Modules\Ads\Actions\SuspendAd;
use App\Modules\Ads\Actions\WriteContent;
use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use App\Modules\Ads\Notifications\AdApproved;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The life of an ad: created pending, approved by the Admin, live until it
 * expires, paused or deleted by its owner, suspended by the Admin.
 *
 * An edit never overwrites what visitors see. It becomes a new pending content
 * version, and the approved version keeps serving the ad until the Admin
 * approves the new one.
 */
class AdService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly FreeAllowance $allowance,
        private readonly BusinessClock $clock,
        private readonly SubscriptionService $subscriptions,
        private readonly AdRepository $repository,
        private readonly RejectAd $rejectAd,
        private readonly ReinstateAd $reinstateAd,
        private readonly SuspendAd $suspendAd,
        private readonly MoveAdCategory $moveAdCategory,
        private readonly DeleteAd $deleteAd,
        private readonly ResumeAd $resumeAd,
        private readonly PauseAd $pauseAd,
        private readonly CreateAd $createAd,
        private readonly SubmitAdEdit $submitAdEdit,
        private readonly WriteContent $writeContent,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function create(User $owner, array $data, array $files = []): Ad
    {
        return $this->createAd->execute($owner, $data, $files);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function submitEdit(Ad $ad, array $data, array $files = [], ?User $actor = null): Ad
    {
        return $this->submitAdEdit->execute($ad, $data, $files, $actor);
    }

    /**
     * A free ad moves into a package without being rewritten: its content is
     * already approved, so nothing goes back to review. What changes is who
     * pays for it. Its duration stops being its own and follows the
     * subscription, and its free place opens at once for the next free ad.
     */
    public function moveToPackage(Ad $ad, ?Subscription $subscription, User $actor): Ad
    {
        if ($ad->funding_source === AdFunding::Package) {
            throw ValidationException::withMessages(['ad' => __('packages.already_in_package')]);
        }

        if ($ad->status === AdStatus::Suspended) {
            throw ValidationException::withMessages(['ad' => __('ads.suspended_ad')]);
        }

        if (! $ad->approvedContent()->exists()) {
            throw ValidationException::withMessages(['ad' => __('packages.move_needs_approved_ad')]);
        }

        $subscription ??= $this->subscriptions->usableFor($ad->user, $ad->category);

        if ($subscription === null
            || ! in_array($subscription->status, [SubscriptionStatus::Approved, SubscriptionStatus::Active], true)
            || $subscription->remainingAds() < 1) {
            throw ValidationException::withMessages(['subscription_id' => __('packages.no_subscription')]);
        }

        $slot = $this->subscriptions->nextSlot($subscription);

        if ($slot === null) {
            throw ValidationException::withMessages(['subscription_id' => __('packages.no_subscription')]);
        }

        return DB::transaction(function () use ($ad, $subscription, $slot, $actor) {
            $old = [
                'funding' => $ad->funding_source->value,
                'status' => $ad->status->value,
                'expires_at' => $ad->expires_at?->toIso8601String(),
            ];

            // An expired ad gets its life back under the package; a live or
            // paused one keeps the state its owner left it in, and a pending
            // edit keeps waiting for review while the approved version serves.
            $status = $ad->status === AdStatus::Expired ? AdStatus::Live : $ad->status;

            $ad->forceFill([
                'subscription_id' => $subscription->getKey(),
                'package_slot_id' => $slot->getKey(),
                'funding_source' => AdFunding::Package,
                'free_cycle_started_on' => null,
                'free_place_id' => null,
                'expires_at' => null,
                'status' => $status,
                'published_at' => $status === AdStatus::Live
                    ? ($ad->published_at ?? $this->clock->now())
                    : $ad->published_at,
            ])->save();

            $this->audit->record('ad.moved_to_package', $ad, $old, [
                'funding' => AdFunding::Package->value,
                'subscription_id' => $subscription->getKey(),
                'package_slot_id' => $slot->getKey(),
                'status' => $status->value,
            ], $actor);

            // The first paid ad that is live starts the subscription's clock.
            if ($status === AdStatus::Live) {
                $this->subscriptions->startForAd($ad->refresh());
            }

            return $ad->refresh();
        });
    }

    /**
     * The other way round: an ad whose time ran out (its paid subscription
     * ended, or its own period did) goes back under the free allowance, if the
     * owner still has a free place. It keeps its approved content, so nothing
     * goes back to review, and it runs on the free rules from that moment.
     */
    public function moveToFreeAllowance(Ad $ad, User $actor): Ad
    {
        if ($ad->funding_source === AdFunding::Free) {
            throw ValidationException::withMessages(['ad' => __('ads.already_free')]);
        }

        if ($ad->status !== AdStatus::Expired) {
            throw ValidationException::withMessages(['ad' => __('ads.only_expired_can_go_free')]);
        }

        if (! $ad->approvedContent()->exists()) {
            throw ValidationException::withMessages(['ad' => __('packages.move_needs_approved_ad')]);
        }

        if ($ad->category->isRestrictedBranch()) {
            throw ValidationException::withMessages(['ad' => __('packages.restricted_category')]);
        }

        if (! $this->allowance->canTake($ad->user)) {
            throw ValidationException::withMessages(['funding' => __('ads.no_free_allowance')]);
        }

        $place = $this->allowance->nextPlace($ad->user);

        // A free place may allow less media than the package the ad came from.
        // An ad that no longer fits cannot come back free: the owner edits it,
        // and the edit goes to review like any other.
        if ($place !== null && ! $this->fits($ad->approvedContent, $place)) {
            throw ValidationException::withMessages(['ad' => __('ads.free_slot_too_small')]);
        }

        return DB::transaction(function () use ($ad, $place, $actor) {
            $old = [
                'funding' => $ad->funding_source->value,
                'status' => $ad->status->value,
                'subscription_id' => $ad->subscription_id,
            ];

            $publishedAt = $this->clock->now();

            $ad->forceFill([
                'subscription_id' => null,
                'package_slot_id' => null,
                'free_place_id' => $place?->getKey(),
                'funding_source' => AdFunding::Free,
                'status' => AdStatus::Live,
                'published_at' => $publishedAt,
                'expires_at' => $publishedAt->addDays($this->allowance->durationDays()),
            ])->save();

            $this->allowance->take($ad);

            $this->audit->record('ad.moved_to_free_allowance', $ad, $old, [
                'funding' => AdFunding::Free->value,
                'status' => AdStatus::Live->value,
                'expires_at' => $ad->expires_at?->toIso8601String(),
            ], $actor);

            return $ad->refresh();
        });
    }

    /**
     * Whether the ad's approved media fits a slot's limits.
     */
    private function fits(AdContent $content, FreePlace $place): bool
    {
        $images = $content->getMedia(AdContent::COLLECTION_IMAGES);
        $videos = $content->getMedia(AdContent::COLLECTION_VIDEO);

        if ($images->count() > $place->max_images || $videos->count() > $place->max_video_files) {
            return false;
        }

        foreach ($images as $image) {
            if ((int) $image->size > $place->max_image_kb * 1024) {
                return false;
            }
        }

        foreach ($videos as $video) {
            if ((int) $video->size > $place->max_video_kb * 1024) {
                return false;
            }
        }

        return true;
    }

    public function approve(Ad $ad, User $admin): Ad
    {
        $content = $ad->pendingContent;

        if ($content === null) {
            throw ValidationException::withMessages(['ad' => __('ads.nothing_to_review')]);
        }

        // An approval on an ad that already had a published version is an edit
        // approval, and the message says so.
        $wasEdit = $ad->approvedContent()->exists();

        return DB::transaction(function () use ($ad, $content, $admin, $wasEdit) {
            $old = ['status' => $ad->status->value];

            $content->forceFill([
                'status' => AdContentStatus::Approved,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            $publishedAt = $this->clock->now();

            $ad->forceFill([
                'status' => AdStatus::Live,
                'published_at' => $publishedAt,
                'expires_at' => $publishedAt->addDays($this->allowance->durationDays()),
                'slug' => $content->slug,
                'rejection_reason' => null,
                'price' => $this->priceFrom($content),
            ])->save();

            $this->audit->record('ad.approved', $ad, $old, [
                'status' => AdStatus::Live->value,
                'version' => $content->version,
            ], $admin);

            // A paid ad that goes live starts its subscription: the period
            // runs from here, not from the payment.
            $this->subscriptions->startForAd($ad->refresh());

            $ad->user->notify(new AdApproved($ad, $wasEdit));

            return $ad->refresh();
        });
    }

    public function reject(Ad $ad, User $admin, string $reason): Ad
    {
        return $this->rejectAd->execute($ad, $admin, $reason);
    }

    public function pause(Ad $ad, ?User $actor = null): Ad
    {
        return $this->pauseAd->execute($ad, $actor);
    }

    public function resume(Ad $ad, ?User $actor = null): Ad
    {
        return $this->resumeAd->execute($ad, $actor);
    }

    /**
     * Deleting is the owner's choice, and only for an ad that is not live. The
     * place comes back, and the ad, its media and its reviews are removed a
     * month later.
     */
    public function delete(Ad $ad, ?User $actor = null): void
    {
        $this->deleteAd->execute($ad, $actor);
    }

    public function moveCategory(Ad $ad, Category $category, User $admin): Ad
    {
        return $this->moveAdCategory->execute($ad, $category, $admin);
    }

    public function suspend(Ad $ad, string $reason, User $admin): Ad
    {
        return $this->suspendAd->execute($ad, $reason, $admin);
    }

    public function reinstate(Ad $ad, User $admin): Ad
    {
        return $this->reinstateAd->execute($ad, $admin);
    }

    /**
     * Ads whose time ran out stop being live. Their place does not come back
     * inside the same cycle: it reopens with the next one.
     */
    public function expireDue(): int
    {
        $ads = $this->repository->dueToExpire();

        foreach ($ads as $ad) {
            $ad->forceFill(['status' => AdStatus::Expired])->save();

            $this->audit->record('ad.expired', $ad, ['status' => AdStatus::Live->value], ['status' => AdStatus::Expired->value]);
        }

        return $ads->count();
    }

    /**
     * A month after deletion the ad and everything under it is gone for good.
     */
    public function purgeDeleted(): int
    {
        $ads = $this->repository->deletedBefore(now()->subMonth());

        foreach ($ads as $ad) {
            foreach ($ad->contents()->with('media')->get() as $content) {
                $this->writeContent->clear($content);
                $content->values()->delete();
                $content->delete();
            }

            $ad->forceDelete();
        }

        return $ads->count();
    }

    /**
     * The price the ad shows, taken from the answer of the category's price
     * field: a category without one has no price, and the card simply omits it.
     */
    private function priceFrom(AdContent $content): ?string
    {
        $raw = $content->values()
            ->whereHas('field', fn ($query) => $query->where('key', 'price'))
            ->value('value');

        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $number = is_array($decoded) ? reset($decoded) : $decoded;

        return is_numeric($number) ? number_format((float) $number, 2, '.', '') : null;
    }
}
