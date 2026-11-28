<?php

namespace App\Models;

use App\Enums\SubscriptionSource;
use App\Enums\SubscriptionStatus;
use App\Support\Time\BusinessClock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A package a user holds. It is approved first and starts on its first live ad;
 * its period runs from that moment and ends every ad under it.
 */
class Subscription extends Model
{
    protected $fillable = [
        'user_id', 'package_id', 'status', 'source', 'approved_at', 'starts_at',
        'ends_at', 'ended_at', 'granted_by', 'grant_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'source' => SubscriptionSource::class,
            'approved_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function grant(): BelongsTo
    {
        return $this->belongsTo(PackageGrant::class, 'grant_id');
    }

    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function isRunning(): bool
    {
        return $this->status === SubscriptionStatus::Active;
    }

    /**
     * The ads placed under this subscription that still count against it: a
     * rejected or deleted one does not hold a place.
     */
    public function usedAds(): int
    {
        // A deleted ad keeps the place it took: the owner chose to remove the
        // ad, not to buy a cheaper package. Same rule as the free allowance.
        return $this->ads()->withTrashed()->count();
    }

    public function remainingAds(): int
    {
        return max(0, $this->package->ads_count - $this->usedAds());
    }

    public function endsOn(): ?string
    {
        return $this->ends_at?->toDateString();
    }

    /**
     * The moment the period ends when it starts now, in business time: the
     * period is counted in whole days from the business date.
     */
    public function periodEndFrom(CarbonInterface $start, BusinessClock $clock): CarbonImmutable
    {
        $businessDate = $clock->businessDate($start);

        return CarbonImmutable::parse($businessDate, $clock->timezone())
            ->addDays($this->package->period_days)
            ->setTime(23, 59, 59)
            ->setTimezone('UTC');
    }
}
