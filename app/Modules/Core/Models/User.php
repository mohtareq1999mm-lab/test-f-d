<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Database\Factories\UserFactory;
use App\Modules\Core\Domain\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'mobile',
        'area',
        'location_id',
        'password',
        'google_id',
        'status',
        'locale',
        'terms_version',
        'terms_accepted_at',
        'free_granted_at',
        'free_cycle_started_on',
        'suspended_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'token_version',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'token_version' => 'integer',
            'free_granted_at' => 'datetime',
            'free_cycle_started_on' => 'date',
        ];
    }

    /**
     * @return HasMany<VerificationCode, $this>
     */
    public function verificationCodes(): HasMany
    {
        return $this->hasMany(VerificationCode::class);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /**
     * Accounts created through Google arrive without a mobile number or area,
     * and both are needed before the person can post an ad.
     */
    public function needsProfileDetails(): bool
    {
        return blank($this->mobile) || blank($this->area);
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return ['ver' => $this->token_version];
    }

    /**
     * Layout direction for the language this user reads the platform in.
     */
    public function direction(): string
    {
        return config(
            'core.directions.'.($this->locale ?? config('core.default_locale')),
            'ltr',
        );
    }
}
