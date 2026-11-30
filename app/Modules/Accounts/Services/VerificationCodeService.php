<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Domain\Exceptions\Auth\CodeLockedException;
use App\Modules\Accounts\Domain\Exceptions\Auth\ExpiredCodeException;
use App\Modules\Accounts\Domain\Exceptions\Auth\InvalidCodeException;
use App\Modules\Accounts\Domain\Exceptions\Auth\TooManyCodeRequestsException;
use App\Modules\Accounts\Notifications\ResetPasswordCode;
use App\Modules\Accounts\Notifications\VerifyEmailCode;
use App\Modules\Core\Domain\Enums\VerificationPurpose;
use App\Modules\Core\Models\User;
use App\Modules\Core\Models\VerificationCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Issues and checks the one-time codes used to verify an email address and to
 * reset a password. Codes are stored hashed, expire after ten minutes, allow
 * five wrong attempts, and cannot be requested more than once a minute or five
 * times an hour.
 */
class VerificationCodeService
{
    public function issue(User $user, VerificationPurpose $purpose, ?string $ip = null): VerificationCode
    {
        $this->ensureResendAllowed($user, $purpose);

        $code = $this->generateCode();

        $record = DB::transaction(function () use ($user, $purpose, $code, $ip) {
            // A new code replaces any code that is still waiting to be used.
            VerificationCode::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            return VerificationCode::create([
                'user_id' => $user->id,
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes((int) config('accounts.codes.ttl_minutes')),
                'sent_at' => now(),
                'ip' => $ip,
            ]);
        });

        $this->send($user, $purpose, $code);

        return $record;
    }

    public function verify(User $user, VerificationPurpose $purpose, string $code): VerificationCode
    {
        $record = VerificationCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($record === null) {
            throw new InvalidCodeException;
        }

        if ($record->attempts >= (int) config('accounts.codes.max_attempts')) {
            throw new CodeLockedException;
        }

        if ($record->expires_at->isPast()) {
            throw new ExpiredCodeException;
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            throw new InvalidCodeException;
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return $record;
    }

    private function ensureResendAllowed(User $user, VerificationPurpose $purpose): void
    {
        $sent = VerificationCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose);

        $lastMinute = (clone $sent)->where('sent_at', '>=', now()->subMinute())->count();

        if ($lastMinute >= (int) config('accounts.codes.resend_per_minute')) {
            throw new TooManyCodeRequestsException;
        }

        $lastHour = (clone $sent)->where('sent_at', '>=', now()->subHour())->count();

        if ($lastHour >= (int) config('accounts.codes.resend_per_hour')) {
            throw new TooManyCodeRequestsException;
        }
    }

    private function send(User $user, VerificationPurpose $purpose, string $code): void
    {
        $user->notify(match ($purpose) {
            VerificationPurpose::EmailVerification => new VerifyEmailCode($code),
            VerificationPurpose::PasswordReset => new ResetPasswordCode($code),
        });
    }

    private function generateCode(): string
    {
        $length = (int) config('accounts.codes.length');

        return str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);
    }
}
