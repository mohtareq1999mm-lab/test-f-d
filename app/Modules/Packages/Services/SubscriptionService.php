<?php

namespace App\Modules\Packages\Services;

use App\Modules\Ads\Enums\AdFunding;
use App\Modules\Ads\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Enums\SubscriptionSource;
use App\Modules\Packages\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\PackageSlot;
use App\Modules\Packages\Models\Subscription;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A subscription is approved first and starts on its first live ad, so an
 * advertiser never loses days waiting for review. Its period ends every ad
 * under it.
 *
 * Two rules here are provisional until the Product Owner answers (see
 * docs/specs/epic-4-packages-and-subscriptions/README.md): a gift starting at
 * the Admin's chosen date, and what an ad does when its subscription ends.
 * Both live in one method each, so changing them is local.
 */
class SubscriptionService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly BusinessClock $clock,
    ) {}

    /**
     * A subscription that is paid for but not started yet. A gift is the
     * exception: the Admin hands over a period he chooses.
     */
    public function create(
        User $user,
        Package $package,
        SubscriptionSource $source,
        ?User $grantedBy = null,
        ?CarbonInterface $startsAt = null,
        ?CarbonInterface $endsAt = null,
        ?string $note = null,
    ): Subscription {
        $gift = $source === SubscriptionSource::AdminGift;

        if ($gift && $startsAt === null) {
            throw ValidationException::withMessages(['starts_at' => __('packages.gift_needs_dates')]);
        }

        return DB::transaction(function () use ($user, $package, $source, $grantedBy, $startsAt, $endsAt, $note, $gift) {
            $subscription = Subscription::create([
                'user_id' => $user->getKey(),
                'package_id' => $package->getKey(),
                'status' => $gift ? SubscriptionStatus::Active : SubscriptionStatus::Approved,
                'source' => $source,
                'approved_at' => now(),
                'starts_at' => $gift ? $startsAt : null,
                'ends_at' => $gift ? ($endsAt ?? $this->periodEnd($package, $startsAt)) : null,
                'granted_by' => $grantedBy?->getKey(),
                'note' => $note,
            ]);

            $this->audit->record('subscription.created', $subscription, [], [
                'package_id' => $package->getKey(),
                'source' => $source->value,
                'status' => $subscription->status->value,
            ], $grantedBy);

            return $subscription->refresh();
        });
    }

    /**
     * The clock starts here, when the first ad under the subscription is
     * approved and live.
     */
    public function start(Subscription $subscription): Subscription
    {
        if ($subscription->status !== SubscriptionStatus::Approved) {
            return $subscription;
        }

        $startsAt = $this->clock->now();

        $subscription->forceFill([
            'status' => SubscriptionStatus::Active,
            'starts_at' => $startsAt,
            'ends_at' => $this->periodEnd($subscription->package, $startsAt),
        ])->save();

        $this->audit->record('subscription.started', $subscription, ['status' => SubscriptionStatus::Approved->value], [
            'status' => SubscriptionStatus::Active->value,
            'ends_at' => $subscription->ends_at?->toIso8601String(),
        ]);

        return $subscription->refresh();
    }

    /**
     * Ending is idempotent: a subscription that already ended changes nothing,
     * so the daily job can run twice.
     */
    public function end(Subscription $subscription): bool
    {
        if ($subscription->status === SubscriptionStatus::Ended) {
            return false;
        }

        return DB::transaction(function () use ($subscription) {
            $old = ['status' => $subscription->status->value];

            $subscription->forceFill([
                'status' => SubscriptionStatus::Ended,
                'ended_at' => now(),
            ])->save();

            // Every ad under it stops at once; a paused or pending one too, so
            // nothing comes back after the period ended.
            $subscription->ads()->whereIn('status', [
                AdStatus::Live, AdStatus::Paused, AdStatus::Pending,
            ])->update(['status' => AdStatus::Expired]);

            $this->audit->record('subscription.ended', $subscription, $old, [
                'status' => SubscriptionStatus::Ended->value,
            ]);

            return true;
        });
    }

    /**
     * The daily job: every running subscription whose period is over ends, and
     * its ads stop. Returns how many ended.
     */
    public function expireDue(?CarbonInterface $at = null): int
    {
        $due = Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $at ?? now())
            ->get();

        $ended = 0;

        foreach ($due as $subscription) {
            $ended += $this->end($subscription) ? 1 : 0;
        }

        return $ended;
    }

    /**
     * The subscription a new paid ad may use: one with ads left, that unlocks
     * the ad's category, and that has not ended.
     */
    public function usableFor(User $user, Category $category): ?Subscription
    {
        return Subscription::query()
            ->forUser($user->getKey())
            ->whereIn('status', [SubscriptionStatus::Approved, SubscriptionStatus::Active])
            // A gift the Admin dated in the future is not spendable yet.
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->with(['package.slots', 'package.categories'])
            ->orderBy('id')
            ->get()
            ->first(fn (Subscription $subscription) => $subscription->remainingAds() > 0
                && (! $category->isRestrictedBranch() || $subscription->package->unlocks($category)));
    }

    /**
     * The first slot no ad of the subscription has taken yet.
     */
    public function nextSlot(Subscription $subscription): ?PackageSlot
    {
        $taken = $subscription->ads()->whereNotNull('package_slot_id')->pluck('package_slot_id')->all();

        return $subscription->package->slots
            ->first(fn (PackageSlot $slot) => ! in_array($slot->getKey(), $taken, true));
    }

    /**
     * @return Collection<int, Subscription>
     */
    public function forUser(User $user): Collection
    {
        return Subscription::query()
            ->forUser($user->getKey())
            ->with('package')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The period runs from the business date the subscription started.
     */
    public function periodEnd(Package $package, ?CarbonInterface $start): ?CarbonInterface
    {
        if ($start === null) {
            return null;
        }

        $date = $this->clock->businessDate($start);

        return CarbonImmutable::parse($date, $this->clock->timezone())
            ->addDays($package->period_days)
            ->setTime(23, 59, 59)
            ->setTimezone('UTC');
    }

    /**
     * A paid ad that is approved while its subscription is still approved
     * starts the subscription. Called from the approval path.
     */
    public function startForAd(Ad $ad): void
    {
        if ($ad->funding_source !== AdFunding::Package || $ad->subscription === null) {
            return;
        }

        $this->start($ad->subscription);
    }
}
