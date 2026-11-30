<?php

namespace App\Modules\Accounts\Repositories\Contracts;

use App\Modules\Core\Domain\Enums\VerificationPurpose;
use App\Modules\Core\Models\VerificationCode;
use Carbon\CarbonInterface;

interface VerificationCodeRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): VerificationCode;

    /**
     * Mark every unused code of this user and purpose as consumed.
     */
    public function consumePending(int|string $userId, VerificationPurpose $purpose): void;

    /**
     * The newest code that was not used yet.
     */
    public function latestPending(int|string $userId, VerificationPurpose $purpose): ?VerificationCode;

    /**
     * How many codes were sent to this user for this purpose since the moment.
     */
    public function sentSince(int|string $userId, VerificationPurpose $purpose, CarbonInterface $since): int;
}
