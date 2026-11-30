<?php

namespace App\Modules\Accounts\Jobs;

use App\Modules\Accounts\Domain\Enums\GrantStatus;
use App\Modules\Accounts\Models\FreeGrant;
use App\Modules\Accounts\Services\FreeGrantService;
use App\Modules\Core\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * One chunk of a renew run. Safe to run twice: resetting a cycle that already
 * started today changes nothing.
 */
class RenewFreeForChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<int, int>  $userIds
     */
    public function __construct(
        public readonly int $grantId,
        public readonly array $userIds,
    ) {}

    public function handle(FreeGrantService $grants): void
    {
        $grant = FreeGrant::query()->with('grantedBy')->find($this->grantId);

        if ($grant === null || $grant->status === GrantStatus::Abandoned) {
            return;
        }

        $users = User::query()->whereIn('id', $this->userIds)->get();

        foreach ($users as $user) {
            $grants->renewFor($user, $grant->grantedBy);
        }

        DB::transaction(function () use ($grant, $users): void {
            $grant->increment('granted_count', $users->count());
            $grant->refresh();

            if ($grant->granted_count >= $grant->total_users) {
                $grant->forceFill([
                    'status' => GrantStatus::Completed,
                    'finished_at' => now(),
                ])->save();
            }
        });
    }
}
