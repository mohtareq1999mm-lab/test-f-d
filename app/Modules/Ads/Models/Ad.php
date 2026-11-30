<?php

namespace App\Modules\Ads\Models;

use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Services\FreeAllowance;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Location;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\PackageSlot;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

/**
 * One ad: who owns it, where it sits, what state it is in, and how long it may
 * stay live. The words and the answers live in its content versions, so an edit
 * can wait for review while the approved version keeps being the one visitors
 * read.
 */
class Ad extends Model
{
    use Searchable, SoftDeletes;

    protected $fillable = [
        'user_id', 'subscription_id', 'package_slot_id', 'category_id', 'location_id', 'status', 'funding_source',
        'free_cycle_started_on', 'slug', 'contact_whatsapp', 'contact_phone',
        'whatsapp_number', 'phone_number', 'published_at', 'expires_at',
        'rejection_reason', 'suspension_reason', 'price', 'is_pinned', 'queue_rank',
        'reviews_count', 'good_reviews_count', 'rating_avg', 'advertiser_rating_avg',
    ];

    protected function casts(): array
    {
        return [
            'status' => AdStatus::class,
            'funding_source' => AdFunding::class,
            'free_cycle_started_on' => 'date',
            'contact_whatsapp' => 'boolean',
            'contact_phone' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'price' => 'decimal:2',
            'is_pinned' => 'boolean',
            'queue_rank' => 'integer',
            'reviews_count' => 'integer',
            'good_reviews_count' => 'integer',
            'rating_avg' => 'decimal:2',
            'advertiser_rating_avg' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(AdContent::class)->orderByDesc('version');
    }

    /**
     * The version visitors read: the newest approved one.
     */
    public function approvedContent(): HasOne
    {
        return $this->hasOne(AdContent::class)
            ->where('status', AdContentStatus::Approved)
            ->orderByDesc('version');
    }

    /**
     * The version waiting for the Admin, if any.
     */
    public function pendingContent(): HasOne
    {
        return $this->hasOne(AdContent::class)
            ->where('status', AdContentStatus::Pending)
            ->orderByDesc('version');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function freePlace(): BelongsTo
    {
        return $this->belongsTo(FreePlace::class);
    }

    public function packageSlot(): BelongsTo
    {
        return $this->belongsTo(PackageSlot::class);
    }

    public function contactEvents(): HasMany
    {
        return $this->hasMany(AdContactEvent::class);
    }

    /**
     * What a visitor may see: live, not expired, not deleted.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', AdStatus::Live)
            ->where(fn (Builder $inner) => $inner
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * The subscription this ad is under, when it is running: rights apply only
     * to ads under an active subscription.
     */
    public function activeSubscription(): ?Subscription
    {
        if ($this->subscription === null || ! $this->subscription->isRunning()) {
            return null;
        }

        if ($this->subscription->ends_at !== null && $this->subscription->ends_at->isPast()) {
            return null;
        }

        return $this->subscription;
    }

    /**
     * What this ad may do on the platform. A free ad has no rights; a paid ad
     * takes them from its package while its subscription runs.
     *
     * @return array<string, mixed>
     */
    public function rights(): array
    {
        // A free ad takes the placement the Admin gave the free ads.
        if ($this->funding_source === AdFunding::Free) {
            return app(FreeAllowance::class)->placement();
        }

        $subscription = $this->activeSubscription();

        if ($subscription === null) {
            return ['home_ads_count' => 0, 'top_of_category' => false, 'related_ads' => false];
        }

        $package = $subscription->package;

        return [
            'home_ads_count' => (int) $package->home_ads_count,
            'top_of_category' => (bool) $package->top_of_category,
            'related_ads' => (bool) $package->related_ads,
        ];
    }

    public function isVisible(): bool
    {
        return $this->status === AdStatus::Live
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function address(): string
    {
        return $this->slug === null || $this->slug === ''
            ? (string) $this->getKey()
            : $this->getKey().'-'.$this->slug;
    }

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    |
    | Only a live, unexpired ad belongs in the search engine. What it holds is
    | the approved version's text, already normalized, so a visitor's spelling
    | does not decide whether he finds it.
    |
    */

    public function searchableAs(): string
    {
        return 'ads';
    }

    public function shouldBeSearchable(): bool
    {
        return $this->status === AdStatus::Live
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        $content = $this->approvedContent;

        return [
            'id' => (int) $this->getKey(),
            'title' => $content?->title,
            'text' => (string) ($content?->search_text ?? ''),
            'category_id' => (int) $this->category_id,
            'location_id' => $this->location_id === null ? null : (int) $this->location_id,
            'price' => $this->price === null ? null : (float) $this->price,
            'published_at' => $this->published_at?->getTimestamp(),
            'is_pinned' => (bool) $this->is_pinned,
            'queue_rank' => $this->queue_rank,
            'funding_source' => $this->funding_source->value,
            'reviews_count' => (int) $this->reviews_count,
            'good_reviews_count' => (int) $this->good_reviews_count,
            'rating_avg' => (float) $this->rating_avg,
        ];
    }
}
