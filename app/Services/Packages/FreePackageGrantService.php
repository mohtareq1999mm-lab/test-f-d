<?php

namespace App\Services\Packages;

use App\Enums\GrantStatus;
use App\Enums\SubscriptionSource;
use App\Enums\SubscriptionStatus;
use App\Jobs\RunFreePackageGrant;
use App\Models\Package;
use App\Models\PackageGrant;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Time\BusinessClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handing the free package to everybody. Two ways in: the Admin's grant button
 * for the users registered today, and the package's auto-grant switch for the
 * ones who register while it is on. Both end in the same place, so the rules
 * about renewing and about never granting twice live here.
 */
class FreePackageGrantService
{
    /** How many users one queued chunk handles. */
    public const CHUNK = 200;

    /** The note a subscription gets when a registration earned it. */
    public const AUTO_NOTE = 'auto grant on registration';

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SubscriptionService $subscriptions,
        private readonly BusinessClock $clock,
    ) {}

    /**
     * Starts a run for the users registered right now. The users are granted in
     * chunks by queued jobs, so a large table never runs inside the request.
     */
    public function start(Package $package, User $admin, bool $force = false): PackageGrant
    {
        if (! $package->is_free) {
            throw ValidationException::withMessages(['package' => __('packages.grant_only_free')]);
        }

        $running = PackageGrant::query()
            ->where('package_id', $package->getKey())
            ->whereIn('status', [GrantStatus::Queued, GrantStatus::Running])
            ->get();

        // A second click while the first run is still going would hand out two
        // subscriptions, so it is refused instead of queued behind it. A stuck
        // run can be abandoned on purpose, and its chunks then stop.
        if ($running->isNotEmpty() && ! $force) {
            throw ValidationException::withMessages(['package' => __('packages.grant_running')]);
        }

        foreach ($running as $abandoned) {
            $abandoned->forceFill([
                'status' => GrantStatus::Abandoned,
                'finished_at' => now(),
            ])->save();

            $this->audit->record('package.grant_abandoned', $abandoned, [], [
                'granted_count' => $abandoned->granted_count,
                'total_users' => $abandoned->total_users,
            ], $admin);
        }

        $grant = PackageGrant::create([
            'package_id' => $package->getKey(),
            'granted_by' => $admin->getKey(),
            'status' => GrantStatus::Queued,
            'total_users' => User::query()->count(),
        ]);

        $this->audit->record('package.grant_started', $grant, [], [
            'package_id' => $package->getKey(),
            'total_users' => $grant->total_users,
        ], $admin);

        RunFreePackageGrant::dispatch($grant->getKey());

        // The run is queued at this point; a synchronous queue may already have
        // finished it, and the answer still describes what was started.
        return $grant;
    }

    /**
     * Grants the package to one user, or renews the one they already hold.
     * Running the same grant twice for the same user changes nothing.
     */
    public function grantToUser(User $user, Package $package, ?PackageGrant $grant = null, ?User $actor = null): ?Subscription
    {
        return DB::transaction(function () use ($user, $package, $grant, $actor) {
            if ($grant !== null && Subscription::query()
                ->where('grant_id', $grant->getKey())
                ->where('user_id', $user->getKey())
                ->exists()) {
                return null;
            }

            $current = Subscription::query()
                ->forUser($user->getKey())
                ->where('package_id', $package->getKey())
                ->whereIn('status', [SubscriptionStatus::Approved, SubscriptionStatus::Active])
                ->lockForUpdate()
                ->first();

            // A subscription that is paid for and waiting for its first ad has
            // no end date yet. Granting the same package again would leave the
            // user holding two of it, so the grant is skipped and said so.
            if ($current !== null && $current->ends_at === null) {
                $this->audit->record('subscription.grant_skipped', $current, [], [
                    'package_id' => $package->getKey(),
                    'grant_id' => $grant?->getKey(),
                    'reason' => 'already holds this package',
                ], $actor);

                return null;
            }

            if ($current !== null) {
                // A registration is granted once; a retried job must not keep
                // pushing the end date out.
                if ($grant === null && $current->note === self::AUTO_NOTE) {
                    return null;
                }

                $old = ['ends_at' => $current->ends_at?->toIso8601String()];

                // A period that already ran out is renewed from now, not from
                // its old end, so the user gets the whole period again.
                $from = $current->ends_at->isFuture() ? $current->ends_at : $this->clock->now();

                $current->forceFill([
                    'status' => SubscriptionStatus::Active,
                    'ends_at' => $current->periodEndFrom($from, $this->clock),
                    'grant_id' => $grant?->getKey() ?? $current->grant_id,
                    'granted_by' => $actor?->getKey() ?? $current->granted_by,
                ])->save();

                $this->audit->record('subscription.renewed', $current, $old, [
                    'ends_at' => $current->ends_at?->toIso8601String(),
                    'grant_id' => $grant?->getKey(),
                ], $actor);

                return $current->refresh();
            }

            $startsAt = $this->clock->now();

            $subscription = Subscription::create([
                'user_id' => $user->getKey(),
                'package_id' => $package->getKey(),
                'status' => SubscriptionStatus::Active,
                'source' => SubscriptionSource::AdminGift,
                'approved_at' => now(),
                'starts_at' => $startsAt,
                'ends_at' => $this->subscriptions->periodEnd($package, $startsAt),
                'granted_by' => $actor?->getKey(),
                'grant_id' => $grant?->getKey(),
                'note' => $grant === null ? self::AUTO_NOTE : __('packages.bulk_grant_note'),
            ]);

            $this->audit->record('subscription.granted', $subscription, [], [
                'package_id' => $package->getKey(),
                'grant_id' => $grant?->getKey(),
                'ends_at' => $subscription->ends_at?->toIso8601String(),
            ], $actor);

            return $subscription->refresh();
        });
    }

    /**
     * A registration that arrives while the free package is switched on gets it
     * straight away, with no Admin involved.
     */
    public function grantOnRegistration(User $user): ?Subscription
    {
        $package = Package::query()->where('is_free', true)->where('auto_grant', true)->first();

        if ($package === null) {
            return null;
        }

        return $this->grantToUser($user, $package);
    }
}
