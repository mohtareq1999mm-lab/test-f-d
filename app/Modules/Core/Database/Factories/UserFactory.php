<?php

namespace App\Modules\Core\Database\Factories;

use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mobile' => '+2010'.fake()->unique()->numerify('#######'),
            'area' => fake()->city(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => UserStatus::Active,
            'locale' => 'ar',
            'terms_version' => config('accounts.terms.current_version'),
            'terms_accepted_at' => now(),
            'remember_token' => Str::random(10),
            // A test user starts with the free places granted, the way the
            // activate switch hands them out at registration.
            'free_granted_at' => now(),
            'free_cycle_started_on' => now()->toDateString(),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
            'status' => UserStatus::Pending,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Suspended,
            'suspended_at' => now(),
        ]);
    }
}
