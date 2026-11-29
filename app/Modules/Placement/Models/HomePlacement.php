<?php

namespace App\Modules\Placement\Models;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An ad the Admin put on the home page, from an hour to an hour. A placement
 * that came from a package ends with the subscription; an override does not.
 */
class HomePlacement extends Model
{
    protected $fillable = [
        'ad_id', 'subscription_id', 'starts_at', 'ends_at', 'position', 'is_override', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'position' => 'integer',
            'is_override' => 'boolean',
        ];
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('starts_at', '<=', now())->where('ends_at', '>=', now());
    }

    /**
     * Whether the placement is on the home page right now: inside its hours,
     * and, when it came from a package, under a subscription that still runs.
     */
    public function isShowing(): bool
    {
        if (! $this->starts_at->isPast() || $this->ends_at->isPast()) {
            return false;
        }

        if ($this->is_override) {
            return true;
        }

        $subscription = $this->subscription;

        return $subscription !== null
            && $subscription->isRunning()
            && ($subscription->ends_at === null || $subscription->ends_at->isFuture());
    }
}
