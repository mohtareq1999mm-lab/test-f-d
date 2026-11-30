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

/**
 * Walks the registered users in chunks and hands each chunk to its own job, so
 * a renew over a big table is many small jobs instead of one long request.
 */
class RunFreeGrant implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $grantId) {}

    public function handle(): void
    {
        $grant = FreeGrant::query()->find($this->grantId);

        if ($grant === null || $grant->isFinished() || $grant->status === GrantStatus::Abandoned) {
            return;
        }

        $grant->forceFill([
            'status' => GrantStatus::Running,
            'started_at' => $grant->started_at ?? now(),
        ])->save();

        User::query()
            ->select('id')
            ->orderBy('id')
            ->chunkById(FreeGrantService::CHUNK, function ($users) use ($grant): void {
                RenewFreeForChunk::dispatch($grant->getKey(), $users->pluck('id')->all());
            });

        if ($grant->total_users === 0) {
            $grant->forceFill([
                'status' => GrantStatus::Completed,
                'finished_at' => now(),
            ])->save();
        }
    }
}
