<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Domain\Enums\GrantStatus;
use App\Modules\Accounts\Jobs\RunFreeGrant;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

/**
 * Giving the free places out: the renew button resets them for everyone
 * registered today, and the activate switch hands them to every new
 * registration. Both end in `FreeAllowance::grant()`, so the rules about the
 * cycle and about never granting twice a day live in one place.
 */
class FreeGrantService
{
    /** How many users one queued chunk handles. */
    public const CHUNK = 200;

    public function __construct(
        private readonly FreeAllowance $allowance,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Starts a renew run over the users registered right now. The users are
     * handled in chunks by queued jobs, so a large table never runs inside the
     * request.
     */
    public function start(User $admin, bool $force = false): FreeGrant
    {
        $running = FreeGrant::query()
            ->whereIn('status', [GrantStatus::Queued, GrantStatus::Running])
            ->get();

        // A second press while the first run is still going would reset the
        // cycles twice; a stuck run can be abandoned on purpose.
        if ($running->isNotEmpty() && ! $force) {
            throw ValidationException::withMessages(['force' => __('free.grant_running')]);
        }

        foreach ($running as $abandoned) {
            $abandoned->forceFill([
                'status' => GrantStatus::Abandoned,
                'finished_at' => now(),
            ])->save();

            $this->audit->record('free.grant_abandoned', $abandoned, [], [
                'granted_count' => $abandoned->granted_count,
                'total_users' => $abandoned->total_users,
            ], $admin);
        }

        $grant = FreeGrant::create([
            'granted_by' => $admin->getKey(),
            'status' => GrantStatus::Queued,
            'total_users' => User::query()->count(),
        ]);

        $this->audit->record('free.grant_started', $grant, [], [
            'total_users' => $grant->total_users,
        ], $admin);

        RunFreeGrant::dispatch($grant->getKey());

        return $grant;
    }

    /**
     * Resets one user's free places. Running it twice the same day changes
     * nothing, so a retried chunk is harmless.
     */
    public function renewFor(User $user, ?User $actor = null): bool
    {
        $renewed = $this->allowance->grant($user);

        if ($renewed) {
            $this->audit->record('free.renewed', $user, [], [
                'cycle_started_on' => $user->refresh()->free_cycle_started_on?->toDateString(),
            ], $actor);
        }

        return $renewed;
    }

    /**
     * A registration that arrives while the activate switch is on gets the free
     * places straight away, with no Admin involved.
     */
    public function grantOnRegistration(User $user): bool
    {
        if (! $this->allowance->grantsAutomatically()) {
            return false;
        }

        return $this->allowance->grant($user);
    }
}
