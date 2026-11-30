<?php

namespace App\Modules\Accounts\Actions;

use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;

/**
 * Resets one user's free places. Running it twice the same day changes
 * nothing, so a retried chunk is harmless.
 */
class RenewFreeGrant
{
    public function __construct(
        private readonly FreeAllowance $allowance,
        private readonly AuditLogger $audit,
    ) {}

    public function execute(User $user, ?User $actor = null): bool
    {
        $renewed = $this->allowance->grant($user);

        if ($renewed) {
            $this->audit->record('free.renewed', $user, [], [
                'cycle_started_on' => $user->refresh()->free_cycle_started_on?->toDateString(),
            ], $actor);
        }

        return $renewed;
    }
}
