<?php

namespace App\Modules\Accounts\Actions;

use App\Modules\Accounts\Domain\Enums\GrantStatus;
use App\Modules\Accounts\Jobs\RunFreeGrant;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Accounts\Repositories\Contracts\FreeGrantRepository;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

/**
 * Starts a renew run over the users registered right now. The users are
 * handled in chunks by queued jobs, so a large table never runs inside the
 * request.
 */
class StartFreeGrant
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly UserRepository $users,
        private readonly FreeGrantRepository $grants,
    ) {}

    public function execute(User $admin, bool $force = false): FreeGrant
    {
        $running = $this->grants->unfinished();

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

        $grant = $this->grants->create([
            'granted_by' => $admin->getKey(),
            'status' => GrantStatus::Queued,
            'total_users' => $this->users->count(),
        ]);

        $this->audit->record('free.grant_started', $grant, [], [
            'total_users' => $grant->total_users,
        ], $admin);

        RunFreeGrant::dispatch($grant->getKey());

        return $grant;
    }
}
