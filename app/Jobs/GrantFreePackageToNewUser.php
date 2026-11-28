<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Packages\FreePackageGrantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * A registration arrives and the free package is switched on: the user gets it
 * off the request, so a slow grant never delays signing up.
 */
class GrantFreePackageToNewUser implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $userId) {}

    public function handle(FreePackageGrantService $grants): void
    {
        $user = User::query()->find($this->userId);

        if ($user !== null) {
            $grants->grantOnRegistration($user);
        }
    }
}
