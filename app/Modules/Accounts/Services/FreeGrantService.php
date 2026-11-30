<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Actions\GrantOnRegistration;
use App\Modules\Accounts\Actions\RenewFreeGrant;
use App\Modules\Accounts\Actions\StartFreeGrant;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;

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
        private readonly StartFreeGrant $startFreeGrant,
        private readonly RenewFreeGrant $renewFreeGrant,
        private readonly GrantOnRegistration $grantOnRegistration,
    ) {}

    /**
     * Starts a renew run over the users registered right now. The users are
     * handled in chunks by queued jobs, so a large table never runs inside the
     * request.
     */
    public function start(User $admin, bool $force = false): FreeGrant
    {
        return $this->startFreeGrant->execute($admin, $force);
    }

    /**
     * Resets one user's free places. Running it twice the same day changes
     * nothing, so a retried chunk is harmless.
     */
    public function renewFor(User $user, ?User $actor = null): bool
    {
        return $this->renewFreeGrant->execute($user, $actor);
    }

    /**
     * A registration that arrives while the activate switch is on gets the free
     * places straight away, with no Admin involved.
     */
    public function grantOnRegistration(User $user): bool
    {
        return $this->grantOnRegistration->execute($user);
    }
}
