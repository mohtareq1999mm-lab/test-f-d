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

/**
 * Walks the registered users in chunks and hands each chunk to its own job, so
 * a run over a big table is many small jobs instead of one long request.
 */
class RunFreePackageGrant implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $grantId) {}

    public function handle(): void
    {
        $grant = PackageGrant::query()->find($this->grantId);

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
            ->chunkById(FreePackageGrantService::CHUNK, function ($users) use ($grant): void {
                GrantFreePackageChunk::dispatch($grant->getKey(), $users->pluck('id')->all());
            });

        if ($grant->total_users === 0) {
            $grant->forceFill([
                'status' => GrantStatus::Completed,
                'finished_at' => now(),
            ])->save();
        }
    }
}
