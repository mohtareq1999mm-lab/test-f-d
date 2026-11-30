<?php

namespace App\Modules\Accounts\Repositories\Eloquent;

use App\Modules\Accounts\Repositories\Contracts\VerificationCodeRepository;
use App\Modules\Core\Domain\Enums\VerificationPurpose;
use App\Modules\Core\Models\VerificationCode;
use Carbon\CarbonInterface;

class EloquentVerificationCodeRepository implements VerificationCodeRepository
{
    public function create(array $attributes): VerificationCode
    {
        return VerificationCode::create($attributes);
    }

    public function consumePending(int|string $userId, VerificationPurpose $purpose): void
    {
        VerificationCode::query()
            ->where('user_id', $userId)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    public function latestPending(int|string $userId, VerificationPurpose $purpose): ?VerificationCode
    {
        return VerificationCode::query()
            ->where('user_id', $userId)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();
    }

    public function sentSince(int|string $userId, VerificationPurpose $purpose, CarbonInterface $since): int
    {
        return VerificationCode::query()
            ->where('user_id', $userId)
            ->where('purpose', $purpose)
            ->where('sent_at', '>=', $since)
            ->count();
    }
}
