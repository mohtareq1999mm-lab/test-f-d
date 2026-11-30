<?php

namespace App\Modules\Packages\Services;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Packages\Actions\ActivateSubscription;
use App\Modules\Packages\Actions\EndSubscription;
use App\Modules\Packages\Actions\PeriodEnd;
use App\Modules\Packages\Domain\Enums\SubscriptionSource;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\PackageSlot;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Repositories\Contracts\SubscriptionRepository;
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
        private readonly SubscriptionRepository $repository,
        private readonly PeriodEnd $periodEnd,
        private readonly ActivateSubscription $activateSubscription,
        private readonly EndSubscription $endSubscription,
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
            $subscription = $this->repository->create([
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
        return $this->activateSubscription->execute($subscription);
    }

    /**
     * Ending is idempotent: a subscription that already ended changes nothing,
     * so the daily job can run twice.
     */
    public function end(Subscription $subscription): bool
    {
        return $this->endSubscription->execute($subscription);
    }

    /**
     * The daily job: every running subscription whose period is over ends, and
     * its ads stop. Returns how many ended.
     */
    public function expireDue(?CarbonInterface $at = null): int
    {
        $due = $this->repository->dueToExpire($at);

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
        return $this->repository->usableFor($user)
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
        return $this->repository->forUser($user);
    }

    /**
     * The period runs from the business date the subscription started.
     */
    public function periodEnd(Package $package, ?CarbonInterface $start): ?CarbonInterface
    {
        return $this->periodEnd->execute($package, $start);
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
