<?php

namespace App\Modules\Accounts\Actions;

use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Core\Models\User;

/**
 * A registration that arrives while the activate switch is on gets the free
 * places straight away, with no Admin involved.
 */
class GrantOnRegistration
{
    public function __construct(
        private readonly FreeAllowance $allowance,
    ) {}

    public function execute(User $user): bool
    {
        if (! $this->allowance->grantsAutomatically()) {
            return false;
        }

        return $this->allowance->grant($user);
    }
}
