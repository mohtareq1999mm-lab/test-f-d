<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Domain\Exceptions\Auth\AccountNotActiveException;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Accounts\Support\GoogleIdentity;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns a verified Google identity into an account: an existing account is
 * linked by email, a new one is created already active because Google has
 * confirmed the address, and both still need a mobile number and area before
 * they can post an ad.
 */
class GoogleAuthService
{
    public function __construct(private readonly UserRepository $users) {}

    public function findOrCreate(GoogleIdentity $identity): User
    {
        $user = $this->users->findByGoogleIdentity($identity->subject, $identity->email);

        if ($user === null) {
            return DB::transaction(fn (): User => $this->users->forceCreate([
                'name' => $identity->name,
                'email' => $identity->email,
                'google_id' => $identity->subject,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
                'locale' => app()->getLocale(),
            ]));
        }

        if ($user->status === UserStatus::Suspended) {
            throw new AccountNotActiveException('auth.account_suspended');
        }

        $attributes = [];

        if ($user->google_id === null) {
            $attributes['google_id'] = $identity->subject;
        }

        // Google has already confirmed this address, so an account that was
        // still waiting for its email code can be activated now.
        if ($user->status === UserStatus::Pending) {
            $attributes['status'] = UserStatus::Active;
            $attributes['email_verified_at'] = now();
        }

        if ($attributes !== []) {
            $user->forceFill($attributes)->save();
        }

        return $user;
    }
}
