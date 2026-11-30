<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A free ad moves into a package without being rewritten: its content is
 * already approved, so nothing goes back to review. What changes is who pays
 * for it. Its duration stops being its own and follows the subscription, and
 * its free place opens at once for the next free ad.
 */
class MoveAdToPackage
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SubscriptionService $subscriptions,
        private readonly BusinessClock $clock,
    ) {}

    public function execute(Ad $ad, ?Subscription $subscription, User $actor): Ad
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
}
