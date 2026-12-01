<?php

namespace App\Modules\Accounts\Database\Seeders;

use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * The first super admin, so a fresh install can sign in to the admin screens.
 *
 * Outside production it falls back to admin@4deal.test / password. In
 * production nothing is invented: set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD
 * (and optionally SEED_ADMIN_NAME and SEED_ADMIN_MOBILE) before seeding, or the
 * seeder skips and says so. It never changes the password of an admin that
 * already exists.
 */
class AdminUserSeeder extends Seeder
{
    public const DEFAULT_EMAIL = 'admin@4deal.test';

    public function run(): void
    {
        $production = app()->isProduction();
        $email = env('SEED_ADMIN_EMAIL') ?: ($production ? null : self::DEFAULT_EMAIL);
        $password = env('SEED_ADMIN_PASSWORD') ?: ($production ? null : 'password');

        if ($email === null || $password === null) {
            $this->command?->warn('No admin created: set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD, then run the seeder again.');

            return;
        }

        $admin = User::query()->where('email', $email)->first();

        if ($admin === null) {
            $admin = new User;
            $admin->forceFill([
                'name' => env('SEED_ADMIN_NAME') ?: 'محمد طارق',
                'email' => $email,
                'mobile' => env('SEED_ADMIN_MOBILE') ?: '+201000000001',
                'area' => 'القاهرة',
                'password' => Hash::make($password),
                'status' => UserStatus::Active,
                'locale' => 'ar',
                'email_verified_at' => now(),
                'terms_version' => config('accounts.terms.current_version'),
                'terms_accepted_at' => now(),
                'free_granted_at' => now(),
                'free_cycle_started_on' => now()->toDateString(),
            ])->save();
        }

        if (! $admin->hasRole('super-admin')) {
            $admin->assignRole('super-admin');
        }
    }
}
