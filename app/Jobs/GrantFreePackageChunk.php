<?php

namespace App\Jobs;

use App\Enums\GrantStatus;
use App\Models\PackageGrant;
use App\Models\User;
use App\Services\Packages\FreePackageGrantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * One chunk of a grant run. Safe to run twice: the service skips a user the
 * same run already reached.
 */
class GrantFreePackageChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<int, int>  $userIds
     */
    public function __construct(
        public readonly int $grantId,
        public readonly array $userIds,
    ) {}

    public function handle(FreePackageGrantService $grants): void
    {
        $grant = PackageGrant::query()->with('package')->find($this->grantId);

        if ($grant === null || $grant->package === null || $grant->status === GrantStatus::Abandoned) {
            return;
        }

        $users = User::query()->whereIn('id', $this->userIds)->get();

        foreach ($users as $user) {
            $grants->grantToUser($user, $grant->package, $grant, $grant->grantedBy);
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
