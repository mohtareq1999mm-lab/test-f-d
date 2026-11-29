<?php

namespace App\Modules\Accounts\Jobs;

use App\Modules\Accounts\Services\FreeGrantService;
use App\Modules\Core\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * A registration arrives while the activate switch is on: the user gets the
 * free places off the request, so a slow grant never delays signing up.
 */
class GrantFreeOnRegistration implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $userId) {}

    public function handle(FreeGrantService $grants): void
    {
        $user = User::query()->find($this->userId);

        if ($user !== null) {
            $grants->grantOnRegistration($user);
        }
    }
}
